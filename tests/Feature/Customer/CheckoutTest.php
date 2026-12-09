<?php

namespace Tests\Feature\Customer;

use App\Enums\OrderStatus;
use App\Enums\StockLogType;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Product $shirt;

    private Product $mug;

    protected function setUp(): void
    {
        parent::setUp();
        $this->store->update(['settings' => ['delivery_inside_dhaka' => 60, 'delivery_outside_dhaka' => 120]]);

        $this->admin = $this->storeUser(['name' => 'A', 'email' => 'a@test.com', 'password' => 'x']);
        $category = Category::create(['name' => 'Shop', 'slug' => 'shop']);
        $this->shirt = $this->withVariants(Product::create([
            'category_id' => $category->id, 'name' => 'Polo Shirt', 'slug' => 'polo', 'price' => 1000, 'discount_price' => 800,
            'low_stock_threshold' => 2,
        ]), ['Size' => ['M', 'L']], 10); // M 5, L 5
        $this->mug = Product::create(['category_id' => $category->id, 'name' => 'Coffee Mug', 'slug' => 'mug', 'price' => 300, 'stock' => 5, 'low_stock_threshold' => 2]);
    }

    private function details(array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'Rahim Uddin',
            'phone' => '+880 1712-345678',
            'delivery_zone' => 'inside_dhaka',
            'city' => 'Mirpur, Dhaka',
            'address' => 'House 12, Road 5, Block C',
            'note' => 'Call before delivery',
        ], $overrides);
    }

    private function fillCart(): void
    {
        $this->post(route('cart.store'), ['product_id' => $this->shirt->id, 'quantity' => 2, 'variant_id' => $this->variantOf($this->shirt, 'M')->id]);
        $this->post(route('cart.store'), ['product_id' => $this->mug->id, 'quantity' => 1]);
    }

    /** Items of the visitor's saved cart (the cart lives in the carts table) */
    private function cartItems(): array
    {
        $token = session('cart_token');

        return $token ? (Cart::firstWhere('token', $token)?->items ?? []) : [];
    }

    public function test_full_cart_checkout_places_order_and_takes_stock(): void
    {
        $this->fillCart();

        $this->get(route('checkout.index'))->assertOk()->assertSee('Delivery details')->assertSee('৳1,900');

        $this->post(route('checkout.details'), $this->details())->assertRedirect(route('checkout.confirm'));

        $this->get(route('checkout.confirm'))->assertOk()
            ->assertSee('01712345678')            // normalised phone
            ->assertSee('Inside Dhaka')
            ->assertSee('৳60')
            ->assertSee('Place Order · ৳1,960');

        $response = $this->post(route('checkout.store'), ['payment_method' => 'cod']);

        $order = Order::with('items')->sole();
        $response->assertRedirect(route('checkout.complete', $order))->assertSessionHas('success');

        $this->assertSame('01712345678', $order->phone);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame('1900.00', $order->subtotal);
        $this->assertSame('60.00', $order->delivery_charge);
        $this->assertSame('1960.00', $order->total);
        $this->assertSame('cod', $order->payment_method);
        $this->assertNotNull($order->stock_deducted_at);
        $this->assertMatchesRegularExpression('/^ORD-\d{6}-\d{5}$/', $order->order_number);

        // The item keeps its own copy of name, option, SKU and prices
        $m = $this->variantOf($this->shirt, 'M');
        $shirtItem = $order->items->firstWhere('product_id', $this->shirt->id);
        $this->assertSame($m->id, $shirtItem->variant_id);
        $this->assertSame(['Size' => 'M'], $shirtItem->variant);
        $this->assertSame('M', $shirtItem->variant_name);
        $this->assertSame('1000.00', $shirtItem->regular_price);
        $this->assertSame('800.00', $shirtItem->unit_price);
        $this->assertSame(2, $shirtItem->quantity);

        // Stock taken out of the variant + logged against the order
        $this->assertSame(3, $m->fresh()->stock);
        $this->assertSame(8, $this->shirt->fresh()->stock);
        $this->assertSame(4, $this->mug->fresh()->stock);
        $log = $this->shirt->stockLogs()->first();
        $this->assertSame(StockLogType::Order, $log->type);
        $this->assertSame(-2, $log->quantity);
        $this->assertSame('M', $log->variant_name);
        $this->assertSame($order->id, $log->order_id);

        // Later price changes or deleting the variant don't touch the order
        $m->update(['price' => 5000]);
        $this->shirt->update(['name' => 'Renamed', 'price' => 9000]);
        $shirtItem->refresh();
        $this->assertSame(['Polo Shirt', '800.00', '1000.00', 'M'], [$shirtItem->product_name, $shirtItem->unit_price, $shirtItem->regular_price, $shirtItem->variant_name]);
        $this->get(route('checkout.complete', $order))->assertSee('Polo Shirt')->assertSee('Size: M')->assertSee('৳1,600');

        // Cart and checkout session cleared, admin notified
        $this->assertEmpty($this->cartItems());
        $this->assertDatabaseCount('carts', 0);   // finished cart is deleted
        $this->assertNull(session('checkout'));
        $this->assertSame('new_order', $this->admin->unreadNotifications()->first()->data['type']);

        $this->get(route('checkout.complete', $order))->assertOk()
            ->assertSee($order->order_number)->assertSee('Thank you, Rahim!')->assertSee('৳1,960');
    }

    public function test_thank_you_page_is_private(): void
    {
        $this->fillCart();
        $this->post(route('checkout.details'), $this->details());
        $this->post(route('checkout.store'), ['payment_method' => 'cod']);
        $order = Order::sole();

        $this->flushSession();
        $this->get(route('checkout.complete', $order))->assertNotFound();
    }

    public function test_outside_dhaka_charge(): void
    {
        $this->fillCart();
        $this->post(route('checkout.details'), $this->details(['delivery_zone' => 'outside_dhaka']));
        $this->post(route('checkout.store'), ['payment_method' => 'cod']);

        $this->assertSame('2020.00', Order::sole()->total);
    }

    public function test_buy_now_checkout_leaves_cart_alone(): void
    {
        $this->post(route('cart.store'), ['product_id' => $this->mug->id, 'quantity' => 1]);
        $cart = $this->cartItems();

        $this->post(route('buy-now'), ['product_id' => $this->shirt->id, 'quantity' => 1, 'variant_id' => $this->variantOf($this->shirt, 'L')->id]);
        $this->post(route('checkout.details'), $this->details(['buy_now' => 1]))->assertRedirect(route('checkout.confirm'));
        $this->get(route('checkout.confirm'))->assertSee('Polo Shirt')->assertDontSee('Coffee Mug');
        $this->post(route('checkout.store'), ['payment_method' => 'cod']);

        $order = Order::with('items')->sole();
        $this->assertSame(['Polo Shirt'], $order->items->pluck('product_name')->all());
        $this->assertSame('860.00', $order->total);
        $this->assertSame($cart, $this->cartItems());       // cart untouched
        $this->assertEmpty(session('buy_now'));
        $this->assertSame(5, $this->mug->fresh()->stock);
    }

    public function test_validation(): void
    {
        $this->fillCart();

        $this->post(route('checkout.details'), $this->details(['phone' => '12345', 'delivery_zone' => 'mars', 'address' => '']))
            ->assertSessionHasErrors(['phone', 'delivery_zone', 'address']);

        foreach (['01712345678', '8801812345678', '+8801912345678', '017 1234 5678'] as $ok) {
            $this->post(route('checkout.details'), $this->details(['phone' => $ok]))->assertSessionHasNoErrors();
        }
        foreach (['01212345678', '0171234567', '+1 202 555 0100'] as $bad) {
            $this->post(route('checkout.details'), $this->details(['phone' => $bad]))->assertSessionHasErrors('phone');
        }

        $this->post(route('checkout.details'), $this->details());
        $this->post(route('checkout.store'), ['payment_method' => 'bitcoin'])->assertSessionHasErrors('payment_method');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_confirm_without_details_or_with_empty_cart_redirects_to_cart(): void
    {
        $this->get(route('checkout.confirm'))->assertRedirect(route('cart.index'))->assertSessionHas('error');
        $this->get(route('checkout.index'))->assertRedirect(route('cart.index'))->assertSessionHas('error', 'Your cart is empty.');
    }

    public function test_stock_sold_out_before_placing_saves_nothing(): void
    {
        $this->fillCart();
        $this->post(route('checkout.details'), $this->details());

        $this->mug->update(['stock' => 0]);   // someone else bought the last mugs

        $this->from(route('checkout.confirm'))->post(route('checkout.store'), ['payment_method' => 'cod'])
            ->assertSessionHas('error', 'Sorry, Coffee Mug is out of stock. Please remove it from your cart.');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertSame(10, $this->shirt->fresh()->stock);
        $this->assertNotEmpty($this->cartItems());
    }

    public function test_double_submit_creates_one_order(): void
    {
        $this->fillCart();
        $this->post(route('checkout.details'), $this->details());

        $this->post(route('checkout.store'), ['payment_method' => 'cod']);
        $this->post(route('checkout.store'), ['payment_method' => 'cod'])->assertSessionHas('error');

        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(8, $this->shirt->fresh()->stock);
    }

    public function test_order_dropping_stock_to_limit_sends_low_stock_alert(): void
    {
        $this->post(route('cart.store'), ['product_id' => $this->mug->id, 'quantity' => 3]);  // 5 → 2 (limit 2)
        $this->post(route('checkout.details'), $this->details());
        $this->post(route('checkout.store'), ['payment_method' => 'cod']);

        $types = $this->admin->unreadNotifications()->get()->pluck('data.type')->sort()->values()->all();
        $this->assertSame(['low_stock', 'new_order'], $types);
    }
}
