<?php

namespace App\Services\Customer;

use App\Contracts\SmsSender;
use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Short order updates to the customer's phone. A failed SMS never stops the order.
 */
class OrderSmsService
{
    public function __construct(private SmsSender $sms) {}

    public function placed(Order $order): void
    {
        $this->send($order, "Thank you! Order {$order->order_number} ({$this->money($order->total)}) is received at "
            .config('shop.name').'. We will call you to confirm.');
    }

    public function statusChanged(Order $order): void
    {
        $text = match ($order->status) {
            OrderStatus::Confirmed => "Order {$order->order_number} is confirmed.",
            OrderStatus::Shipped => "Order {$order->order_number} is on the way. Please keep {$this->money($order->total)} ready (Cash on Delivery).",
            OrderStatus::Delivered => "Order {$order->order_number} is delivered. Thank you for shopping with ".config('shop.name').'!',
            OrderStatus::Cancelled => "Order {$order->order_number} is cancelled. Call us if this is a mistake.",
            default => null,
        };

        if ($text) {
            $this->send($order, $text);
        }
    }

    private function send(Order $order, string $message): void
    {
        try {
            $this->sms->send($order->phone, $message);
        } catch (Throwable $e) {
            Log::warning("SMS for order {$order->order_number} failed: {$e->getMessage()}");
        }
    }

    private function money(mixed $amount): string
    {
        return config('shop.currency_symbol').number_format((float) $amount);
    }
}
