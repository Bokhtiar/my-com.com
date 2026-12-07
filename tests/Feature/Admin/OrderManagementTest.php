<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Enums\StockLogType;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Product $mug;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->storeUser(['name' => 'Boss', 'email' => 'a@test.com', 'password' => 'x']);
        $category = Category::create(['name' => 'Shop', 'slug' => 'shop']);
        $this->mug = Product::create(['category_id' => $category->id, 'name' => 'Coffee Mug', 'slug' => 'mug', 'price' => 300, 'stock' => 10, 'low_stock_threshold' => 0]);
    }

    /** Place a real order through the store so stock is taken out like in production */
    private function placeOrder(int $qty = 3): Order
    {
        $this->post(route('cart.store'), ['product_id' => $this->mug->id, 'quantity' => $qty]);
        $this->post(route('checkout.details'), [
            'customer_name' => 'Rahim Uddin', 'phone' => '01712345678', 'delivery_zone' => 'inside_dhaka',
            'city' => 'Dhaka', 'address' => 'House 1, Road 2',
        ]);
        $this->post(route('checkout.store'), ['payment_method' => 'cod']);
        $this->flushSession();

        return Order::latest('id')->first();
    }

    private function setStatus(Order $order, string $status)
    {
        return $this->actingAs($this->admin, 'admin')
            ->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.status', $order), ['status' => $status]);
    }

    public function test_list_filter_search_and_details(): void
    {
        $order = $this->placeOrder();
        $this->actingAs($this->admin, 'admin');

        $this->get(route('admin.orders.index'))->assertOk()->assertSee($order->order_number)->assertSee('Rahim Uddin');
        // (the order number also shows in the bell, so check the empty state instead)
        $this->get(route('admin.orders.index', ['status' => 'shipped']))->assertSee('No orders match');
        $this->get(route('admin.orders.index', ['q' => '01712345678']))->assertSee($order->order_number);
        $this->get(route('admin.orders.index', ['q' => 'nobody']))->assertSee('No orders match');

        $this->get(route('admin.orders.show', $order))->assertOk()
            ->assertSee('Coffee Mug')->assertSee('Mark as Confirmed')->assertSee('Cancel order')->assertSee('-3');

        $this->get(route('admin.orders.invoice', $order))->assertOk()->assertSee('INVOICE')->assertSee($order->order_number);
    }

    public function test_normal_flow_to_delivered_marks_cod_paid_and_keeps_stock(): void
    {
        $order = $this->placeOrder();
        $this->assertSame(7, $this->mug->fresh()->stock);

        foreach (['confirmed', 'shipped', 'delivered'] as $status) {
            $this->setStatus($order, $status)->assertSessionHas('success');
        }

        $order->refresh();
        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame(7, $this->mug->fresh()->stock);

        // Delivered is final
        $this->setStatus($order, 'cancelled')->assertSessionHas('error');
        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);
    }

    public function test_invalid_jump_is_refused(): void
    {
        $order = $this->placeOrder();

        $this->setStatus($order, 'delivered')->assertSessionHas('error', 'An order cannot go from Pending to Delivered.');
        $this->setStatus($order, 'unknown')->assertSessionHasErrors('status');
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_cancel_restores_stock_and_reopen_takes_it_again(): void
    {
        $order = $this->placeOrder(3);                     // 10 → 7

        $this->setStatus($order, 'cancelled')->assertSessionHas('success');
        $this->assertSame(10, $this->mug->fresh()->stock);
        $this->assertNull($order->fresh()->stock_deducted_at);

        $log = $this->mug->stockLogs()->first();
        $this->assertSame(StockLogType::OrderCancel, $log->type);
        $this->assertSame(3, $log->quantity);
        $this->assertSame($this->admin->id, $log->user_id);

        $this->setStatus($order, 'confirmed')->assertSessionHas('success');   // reopen
        $this->assertSame(7, $this->mug->fresh()->stock);
        $this->assertNotNull($order->fresh()->stock_deducted_at);

        // Cancel → reopen → cancel again never double-counts
        $this->setStatus($order, 'cancelled');
        $this->setStatus($order, 'pending');
        $this->setStatus($order, 'cancelled');
        $this->assertSame(10, $this->mug->fresh()->stock);
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
    }

    public function test_reopen_fails_when_stock_ran_out(): void
    {
        $order = $this->placeOrder(3);
        $this->setStatus($order, 'cancelled');               // back to 10
        $this->mug->update(['stock' => 1]);                   // sold elsewhere meanwhile

        $this->setStatus($order, 'pending')->assertSessionHas('error', 'Not enough stock for Coffee Mug (only 1 left).');

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(1, $this->mug->fresh()->stock);
    }

    public function test_cancel_skips_deleted_products(): void
    {
        $order = $this->placeOrder();
        $this->mug->delete();

        $this->setStatus($order, 'cancelled')->assertSessionHas('success');
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->actingAs($this->admin, 'admin')->get(route('admin.orders.show', $order))->assertSee('deleted product');
    }

    public function test_notification_link_opens_order_and_marks_read(): void
    {
        $order = $this->placeOrder();
        $notification = $this->admin->unreadNotifications()->first();

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.notifications.open', $notification->id))
            ->assertRedirect(route('admin.orders.show', $order->id));

        $this->assertSame(0, $this->admin->unreadNotifications()->count());

        $other = $this->storeUser(['name' => 'B', 'email' => 'b@test.com', 'password' => 'x']);
        $this->actingAs($other, 'admin')->get(route('admin.notifications.open', $notification->id))->assertNotFound();
    }
}
