<?php

namespace App\Services\Customer;

use App\Enums\DeliveryZone;
use App\Enums\OrderStatus;
use App\Enums\StockLogType;
use App\Exceptions\ServiceException;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Notifications\Admin\NewOrderNotification;
use App\Services\Admin\StockService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Checkout in two steps:
 *   1. Begin checkout: customer details are saved in the session (saveDetails)
 *   2. Confirm: review and placeOrder()
 * "Buy now" checks out only the Buy Now item; otherwise the whole cart.
 */
class CheckoutService
{
    private const SESSION_KEY = 'checkout';

    public function __construct(
        private CartService $cart,
        private StockService $stock,
        private OrderSmsService $sms,
    ) {}

    /** Step 1 data: items, totals and saved details for the form */
    public function begin(bool $buyNow): array
    {
        $lines = $this->linesOrFail($buyNow);

        return [
            'lines' => $lines,
            'subtotal' => $this->cart->subtotal($lines),
            'charges' => $this->deliveryCharges(),
            'details' => $this->details() ?? $this->customerDetails(),
            'buyNow' => $buyNow,
        ];
    }

    public function saveDetails(array $details, bool $buyNow): void
    {
        $this->linesOrFail($buyNow);

        session([self::SESSION_KEY => [...$details, 'buy_now' => $buyNow]]);
    }

    /** Step 2 data: everything needed to review before placing the order */
    public function review(): array
    {
        $details = $this->details() ?? throw new ServiceException('Please fill in your delivery details first.');
        $lines = $this->linesOrFail($details['buy_now']);
        $subtotal = $this->cart->subtotal($lines);
        $delivery = $this->deliveryCharge(DeliveryZone::from($details['delivery_zone']));

        return [
            'details' => $details,
            'lines' => $lines,
            'subtotal' => $subtotal,
            'deliveryCharge' => $delivery,
            'total' => $subtotal + $delivery,
            'buyNow' => $details['buy_now'],
        ];
    }

    /**
     * Saves the order and items, takes the stock out, and tells the admins.
     * All of it happens in one transaction: if any item is short of stock, nothing is saved.
     */
    public function placeOrder(string $paymentMethod): Order
    {
        $review = $this->review();
        $details = $review['details'];

        $order = DB::transaction(function () use ($review, $details, $paymentMethod) {
            $order = Order::create([
                'customer_id' => auth('customer')->id(),
                'order_number' => $this->newOrderNumber(),
                'customer_name' => $details['customer_name'],
                'phone' => $details['phone'],
                'address' => $details['address'],
                'city' => $details['city'],
                'delivery_zone' => $details['delivery_zone'],
                'note' => $details['note'] ?? null,
                'subtotal' => $review['subtotal'],
                'delivery_charge' => $review['deliveryCharge'],
                'total' => $review['total'],
                'payment_method' => $paymentMethod,
                'payment_status' => 'unpaid',
                'status' => OrderStatus::Pending,
            ]);

            // Same product/variant order every time, so two checkouts never lock rows in opposite order
            $sorted = $review['lines']->sortBy(fn ($line) => [$line['product']->id, $line['variant']?->id ?? 0]);
            foreach ($sorted as $line) {
                /** @var Product $product */
                $product = $line['product'];
                /** @var ProductVariant|null $variant */
                $variant = $line['variant'];

                // The order keeps its own copy of name, option, SKU and prices: later changes
                // to the product or variant (or deleting them) never change this order
                $order->items()->create([
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                    'product_name' => $product->name,
                    'variant' => $variant?->options,
                    'variant_name' => $variant?->label(),
                    'sku' => $variant?->sku,
                    'regular_price' => $variant ? $variant->regularPrice($product) : $product->price,
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'line_total' => $line['line_total'],
                ]);

                $this->stock->adjust($product, -$line['quantity'], StockLogType::Order, "Order {$order->order_number}", order: $order, variant: $variant);
            }

            $order->update(['stock_deducted_at' => now()]);

            return $order;
        });

        Notification::send($order->store->users, new NewOrderNotification($order));
        $this->sms->placed($order);

        $this->cart->clear($details['buy_now'] ? CartService::BUY_NOW : CartService::CART);
        session()->forget(self::SESSION_KEY);
        session()->push('placed_orders', $order->id);

        return $order;
    }

    /** Only the browser that placed the order (or the customer it belongs to) may see its thank-you page */
    public function canView(Order $order): bool
    {
        return in_array($order->id, session('placed_orders', []), true)
            || ($order->customer_id !== null && $order->customer_id === auth('customer')->id());
    }

    /** A logged-in customer's name, phone and last delivery address, to fill the form */
    private function customerDetails(): array
    {
        $customer = auth('customer')->user();
        if (! $customer) {
            return [];
        }

        $last = $customer->orders()->latest('id')->first(['address', 'city', 'delivery_zone']);

        return array_filter([
            'customer_name' => $customer->name,
            'phone' => $customer->phone,
            'address' => $last?->address,
            'city' => $last?->city,
            'delivery_zone' => $last?->delivery_zone?->value,
        ]);
    }

    public function details(): ?array
    {
        return session(self::SESSION_KEY);
    }

    /** @return array<string, float> zone value => charge */
    public function deliveryCharges(): array
    {
        return collect(DeliveryZone::cases())
            ->mapWithKeys(fn (DeliveryZone $zone) => [$zone->value => $this->deliveryCharge($zone)])
            ->all();
    }

    public function deliveryCharge(DeliveryZone $zone): float
    {
        return (float) config('shop.delivery_charge.'.$zone->value);
    }

    private function linesOrFail(bool $buyNow): Collection
    {
        $lines = $this->cart->lines($buyNow ? CartService::BUY_NOW : CartService::CART);

        if ($lines->isEmpty()) {
            throw new ServiceException($buyNow ? 'Please choose a product first.' : 'Your cart is empty.');
        }

        $short = $lines->first(fn ($line) => ! $line['in_stock']);
        if ($short) {
            $name = $short['product']->name.($short['variant_name'] ? " ({$short['variant_name']})" : '');
            throw new ServiceException($short['stock'] > 0
                ? "Only {$short['stock']} {$name} left in stock. Please update your cart."
                : "Sorry, {$name} is out of stock. Please remove it from your cart.");
        }

        return $lines;
    }

    /** e.g. ORD-261207-48213 */
    private function newOrderNumber(): string
    {
        do {
            $number = 'ORD-'.now()->format('ymd').'-'.random_int(10000, 99999);
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
