<?php

namespace Tests\Feature;

use App\Enums\StoreRole;
use App\Enums\StoreStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Tenancy\CurrentStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * One store must never see or change another store's data.
 */
class TenancyTest extends TestCase
{
    use RefreshDatabase;

    private Store $shopA;

    private Store $shopB;

    private Product $productA;

    private Product $productB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->shopB = $this->useStore($this->createStore('bshop', ['name' => 'B Shop']));
        $this->productB = $this->product('B Secret Lamp', 'lamp');

        // Most tests run in shop A (teststore). Same slug "lamp" is allowed in both shops
        $this->shopA = $this->useStore(Store::firstWhere('subdomain', 'teststore'));
        $this->productA = $this->product('A Desk Lamp', 'lamp');
    }

    private function product(string $name, string $slug): Product
    {
        $category = Category::create(['name' => 'Lights', 'slug' => 'lights']);

        return Product::create(['category_id' => $category->id, 'name' => $name, 'slug' => $slug, 'price' => 500, 'stock' => 10]);
    }

    private function order(string $number): Order
    {
        return Order::create([
            'order_number' => $number, 'customer_name' => 'Rahim', 'phone' => '01712345678', 'address' => 'Mirpur',
            'city' => 'Dhaka', 'delivery_zone' => 'inside_dhaka', 'subtotal' => 500, 'total' => 560,
        ]);
    }

    public function test_new_rows_get_the_current_store(): void
    {
        $this->assertSame($this->shopA->id, $this->productA->store_id);
        $this->assertSame($this->shopB->id, $this->productB->store_id);
        $this->assertSame(['A Desk Lamp'], Product::pluck('name')->all());
    }

    public function test_shop_only_lists_and_opens_its_own_products(): void
    {
        $this->get(route('products.index'))->assertOk()->assertSee('A Desk Lamp')->assertDontSee('B Secret Lamp');
        $this->get('/products/lamp')->assertOk()->assertSee('A Desk Lamp')->assertDontSee('B Secret Lamp');

        $this->useStore($this->shopB);
        $this->get('/products/lamp')->assertOk()->assertSee('B Secret Lamp')->assertDontSee('A Desk Lamp');
        $this->get('/')->assertOk()->assertSee('B Shop');
    }

    public function test_cannot_put_another_stores_product_in_the_cart(): void
    {
        $this->post(route('cart.store'), ['product_id' => $this->productB->id, 'quantity' => 1])->assertSessionHas('error');
        $this->get(route('cart.index'))->assertDontSee('B Secret Lamp');
    }

    public function test_cart_does_not_follow_the_visitor_to_another_store(): void
    {
        $this->post(route('cart.store'), ['product_id' => $this->productA->id, 'quantity' => 1])->assertSessionHas('success');

        $this->useStore($this->shopB);
        $this->get(route('cart.index'))->assertSee('Your cart is empty');
    }

    public function test_admin_cannot_open_or_change_another_stores_rows(): void
    {
        $this->actingAs($this->storeUser(), 'admin');
        $orderB = $this->shopRun($this->shopB, fn () => $this->order('ORD-1'));

        $this->get(route('admin.orders.show', $orderB))->assertNotFound();
        $this->patch(route('admin.orders.status', $orderB), ['status' => 'cancelled'])->assertNotFound();
        $this->get(route('admin.products.edit', $this->productB))->assertNotFound();
        $this->delete(route('admin.products.destroy', $this->productB))->assertNotFound();
        $this->post(route('admin.stock.adjust', $this->productB), ['direction' => 'add', 'quantity' => 5])->assertNotFound();

        $this->get(route('admin.products.index'))->assertSee('A Desk Lamp')->assertDontSee('B Secret Lamp');
        $this->assertSame(10, $this->productB->fresh()->stock);
    }

    public function test_product_form_rejects_another_stores_category(): void
    {
        $this->actingAs($this->storeUser(), 'admin');

        $this->post(route('admin.products.store'), [
            'category_id' => $this->productB->category_id, 'name' => 'Sneaky', 'price' => 100, 'stock' => 1,
        ])->assertSessionHasErrors('category_id');
    }

    public function test_order_numbers_and_slugs_are_unique_per_store_only(): void
    {
        $this->order('ORD-1');
        $this->shopRun($this->shopB, fn () => $this->order('ORD-1'));

        $this->assertSame(1, Order::count());
        $this->assertSame(2, Order::withoutGlobalScope('store')->where('order_number', 'ORD-1')->count());
    }

    public function test_user_can_only_log_in_to_stores_they_work_in(): void
    {
        $this->storeUser(['email' => 'owner@a.com', 'password' => 'secret123']);

        $this->useStore($this->shopB);
        $this->post(route('admin.login.store'), ['email' => 'owner@a.com', 'password' => 'secret123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest('admin');

        $this->useStore($this->shopA);
        $this->post(route('admin.login.store'), ['email' => 'owner@a.com', 'password' => 'secret123'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated('admin');
    }

    public function test_logged_in_user_is_sent_out_of_a_store_they_do_not_work_in(): void
    {
        $this->actingAs($this->storeUser(), 'admin');

        $this->useStore($this->shopB);
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'))->assertSessionHas('error');
        $this->assertGuest('admin');
    }

    public function test_one_user_in_two_stores_sees_each_stores_notifications_separately(): void
    {
        $user = $this->storeUser(['name' => 'Rahim']);
        $this->shopB->users()->attach($user, ['role' => StoreRole::Manager->value]);
        $this->actingAs($user, 'admin');

        // A low stock alert in shop B only
        $this->shopRun($this->shopB, fn () => $this->productB->update(['low_stock_threshold' => 5]));
        $this->useStore($this->shopB);
        $this->post(route('admin.stock.adjust', $this->productB), ['direction' => 'remove', 'quantity' => 6])->assertSessionHas('success');
        $this->get(route('admin.dashboard'))->assertSee('Low stock: B Secret Lamp');

        $this->useStore($this->shopA);
        $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Low stock: B Secret Lamp');
        $this->post(route('admin.notifications.read-all'));
        $this->assertSame(1, $user->unreadNotifications()->count(), 'Reading all in shop A must not touch shop B');
    }

    public function test_uploaded_images_go_to_the_stores_own_folder(): void
    {
        Storage::fake('public');
        $this->actingAs($this->storeUser(), 'admin');

        $this->post(route('admin.categories.store'), ['name' => 'Bags', 'image' => UploadedFile::fake()->image('b.jpg')]);

        $this->assertStringStartsWith("stores/{$this->shopA->id}/", Category::firstWhere('name', 'Bags')->image);
    }

    public function test_unknown_store_main_site_and_suspended_store(): void
    {
        $this->get('http://nope.localhost/')->assertNotFound()->assertSee('Store not found');
        $this->get('http://localhost/')->assertOk()->assertSee(config('lavirax.name'));
        $this->get('http://localhost/products')->assertNotFound();

        $this->shopA->update(['status' => StoreStatus::Suspended]);
        $this->get('/')->assertStatus(503)->assertSee('closed for now');
        $this->get(route('admin.login'))->assertOk();
    }

    public function test_custom_domain_works_only_after_verification(): void
    {
        $this->shopB->update(['custom_domain' => 'bshop.com']);
        $this->get('http://bshop.com/')->assertNotFound();

        $this->shopB->update(['domain_verified_at' => now()]);
        $this->get('http://bshop.com/')->assertOk()->assertSee('B Shop');
        $this->get('http://www.bshop.com/products/lamp')->assertOk()->assertSee('B Secret Lamp');
    }

    /** Creates rows in another store without changing which store the requests go to */
    private function shopRun(Store $store, callable $callback): mixed
    {
        return app(CurrentStore::class)->run($store, $callback);
    }
}
