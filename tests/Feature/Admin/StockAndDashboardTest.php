<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Enums\StockLogType;
use App\Models\Admin;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = Admin::create(['name' => 'Boss', 'email' => 'a@test.com', 'password' => 'x']);
        $this->category = Category::create(['name' => 'Shop', 'slug' => 'shop']);
        $this->actingAs($this->admin, 'admin');
    }

    private function product(string $name, int $stock, int $threshold = 5): Product
    {
        return Product::create(['category_id' => $this->category->id, 'name' => $name, 'slug' => str($name)->slug(),
            'price' => 100, 'stock' => $stock, 'low_stock_threshold' => $threshold]);
    }

    public function test_stock_list_levels(): void
    {
        $this->product('Plenty Item', 50);
        $this->product('Low Item', 3);
        $this->product('Empty Item', 0);

        $this->get(route('admin.stock.index'))->assertOk()->assertSeeInOrder(['Empty Item', 'Low Item', 'Plenty Item']);
        $this->get(route('admin.stock.index', ['level' => 'low']))->assertSee('Low Item')->assertDontSee('Empty Item')->assertDontSee('Plenty Item');
        $this->get(route('admin.stock.index', ['level' => 'out']))->assertSee('Empty Item')->assertDontSee('Low Item');
    }

    public function test_add_and_remove_stock_with_log(): void
    {
        $product = $this->product('Mug', 10);

        $this->post(route('admin.stock.adjust', $product), ['direction' => 'add', 'quantity' => 15, 'note' => 'New shipment'])
            ->assertSessionHas('success', 'Mug: stock is now 25.');
        $this->post(route('admin.stock.adjust', $product), ['direction' => 'remove', 'quantity' => 5, 'note' => 'Damaged']);

        $this->assertSame(20, $product->fresh()->stock);
        $logs = $product->stockLogs()->get();
        $this->assertSame([-5, 15], $logs->pluck('quantity')->all());
        $this->assertSame(StockLogType::Remove, $logs[0]->type);
        $this->assertSame($this->admin->id, $logs[0]->admin_id);

        $this->post(route('admin.stock.adjust', $product), ['direction' => 'remove', 'quantity' => 99])
            ->assertSessionHas('error', 'Not enough stock for Mug (only 20 left).');
        $this->post(route('admin.stock.adjust', $product), ['direction' => 'remove', 'quantity' => 0])->assertSessionHasErrors('quantity');

        $this->get(route('admin.stock.show', $product))->assertOk()->assertSee('New shipment')->assertSee('Damaged')->assertSee('by Boss');
    }

    public function test_threshold_update_and_low_stock_alert_once(): void
    {
        $product = $this->product('Mug', 10, 2);

        $this->patch(route('admin.stock.threshold', $product), ['low_stock_threshold' => 6])->assertSessionHas('success');
        $this->assertSame(6, $product->fresh()->low_stock_threshold);

        $this->post(route('admin.stock.adjust', $product), ['direction' => 'remove', 'quantity' => 4]);  // 10 → 6: alert
        $this->post(route('admin.stock.adjust', $product), ['direction' => 'remove', 'quantity' => 1]);  // 6 → 5: no new alert
        $this->assertSame(1, $this->admin->unreadNotifications()->count());
    }

    public function test_dashboard_numbers(): void
    {
        $this->product('Low Item', 1);

        $make = function (float $total, OrderStatus $status, $when) {
            $order = new Order([
                'order_number' => 'ORD-'.uniqid(), 'customer_name' => 'C', 'phone' => '01712345678', 'address' => 'A', 'city' => 'Dhaka',
                'delivery_zone' => 'inside_dhaka', 'subtotal' => $total, 'delivery_charge' => 0, 'total' => $total, 'status' => $status,
            ]);
            $order->created_at = $when;
            $order->save();
        };

        $make(1000, OrderStatus::Pending, now());
        $make(500, OrderStatus::Delivered, now()->startOfDay()->addMinute());
        $make(9999, OrderStatus::Cancelled, now());                         // never counted
        $make(300, OrderStatus::Delivered, now()->subDays(20));             // outside chart

        $this->get(route('admin.dashboard'))->assertOk()
            ->assertSee("Today's sales")
            ->assertSee('৳1,500')       // today: 1000 + 500
            ->assertSee('2 orders')
            ->assertSee('Low Item')
            ->assertSee('Recent orders')
            ->assertDontSee('৳11,499');   // cancelled order is listed in recent orders but not added to sales

        $this->assertSame('Asia/Dhaka', config('app.timezone'));
    }
}
