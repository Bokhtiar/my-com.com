<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Variants from the customer's side: buying, cancel/reopen, last piece, other stores, old data */
class VariantOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Category $category;

    private Product $shirt;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->storeUser(['name' => 'Boss', 'email' => 'a@test.com', 'password' => 'x']);
        $this->category = Category::create(['name' => 'Shop', 'slug' => 'shop']);
        $this->shirt = $this->withVariants(Product::create([
            'category_id' => $this->category->id, 'name' => 'Polo Shirt', 'slug' => 'polo', 'price' => 1000, 'low_stock_threshold' => 0,
        ]), ['Size' => ['M', 'L']], 4); // M 2, L 2
    }

    /** Places an order for one variant through the shop; returns it (null if refused) */
    private function buy(string $label, int $qty): ?Order
    {
        $before = Order::count();
        $this->post(route('cart.store'), ['product_id' => $this->shirt->id, 'quantity' => $qty, 'variant_id' => $this->variantOf($this->shirt, $label)->id]);
        $this->post(route('checkout.details'), [
            'customer_name' => 'Rahim', 'phone' => '01712345678', 'delivery_zone' => 'inside_dhaka', 'city' => 'Dhaka', 'address' => 'House 1, Road 2',
        ]);
        $this->post(route('checkout.store'), ['payment_method' => 'cod']);

        return Order::count() > $before ? Order::latest('id')->first() : null;
    }

    private function setStatus(Order $order, string $status)
    {
        return $this->actingAs($this->admin, 'admin')->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.status', $order), ['status' => $status]);
    }

    public function test_cancel_puts_stock_back_on_the_variant_and_reopen_takes_it_again(): void
    {
        $order = $this->buy('M', 2);
        $m = $this->variantOf($this->shirt, 'M');
        $this->assertSame([0, 2], [$m->fresh()->stock, $this->shirt->fresh()->stock]);

        $this->setStatus($order, 'cancelled')->assertSessionHas('success');
        $this->assertSame([2, 4], [$m->fresh()->stock, $this->shirt->fresh()->stock]);
        $this->assertSame('M', $this->shirt->stockLogs()->first()->variant_name);

        $this->setStatus($order, 'pending')->assertSessionHas('success');
        $this->assertSame(0, $m->fresh()->stock);

        $this->get(route('admin.orders.show', $order))->assertOk()->assertSee('Size: M');
    }

    public function test_a_removed_variant_cannot_be_reopened(): void
    {
        $order = $this->buy('M', 1);
        $this->setStatus($order, 'cancelled');

        // Owner drops size M; the order keeps its link to the (soft-deleted) variant
        $this->actingAs($this->admin, 'admin')->put(route('admin.products.update', $this->shirt), [
            'category_id' => $this->category->id, 'name' => 'Polo Shirt', 'price' => 1000, 'low_stock_threshold' => 0, 'is_active' => '1',
            'has_variants' => '1', 'options' => [['name' => 'Size', 'values' => 'L']],
            'variants' => [['key' => 'size:l', 'stock' => 2, 'stock_original' => 2, 'is_active' => '1']],
        ])->assertSessionHasNoErrors();
        $this->assertSoftDeleted($order->items()->first()->productVariant);

        $this->setStatus($order, 'pending')->assertSessionHas('error', "Polo Shirt (M) is no longer sold, so this order can't be reopened.");
        $this->assertSame('cancelled', $order->fresh()->status->value);
    }

    public function test_the_last_piece_is_sold_once(): void
    {
        // Two customers put the last 2 L in their carts
        $this->post(route('cart.store'), ['product_id' => $this->shirt->id, 'quantity' => 2, 'variant_id' => $this->variantOf($this->shirt, 'L')->id]);
        $this->flushSession();

        $this->assertNotNull($this->buy('L', 2));
        $this->assertSame(0, $this->variantOf($this->shirt, 'L')->stock);

        // The first customer comes back: refused, nothing saved
        $this->flushSession();
        $this->assertNull($this->buy('L', 1));
        $this->assertSame(1, Order::count());
        $this->assertSame(2, $this->shirt->fresh()->stock); // only M left
    }

    public function test_variant_of_another_store_cannot_be_bought(): void
    {
        $mine = $this->variantOf($this->shirt, 'M');

        $other = $this->useStore($this->createStore('othershop'));
        $category = Category::create(['name' => 'Shop', 'slug' => 'shop']);
        $theirs = $this->withVariants(Product::create(['category_id' => $category->id, 'name' => 'Cap', 'slug' => 'cap', 'price' => 100]), ['Size' => ['S']], 5);

        // On their shop: my variant with their product, and my product
        $this->post(route('cart.store'), ['product_id' => $theirs->id, 'quantity' => 1, 'variant_id' => $mine->id])
            ->assertSessionHas('error', 'This option is no longer available. Please choose again.');
        $this->post(route('cart.store'), ['product_id' => $this->shirt->id, 'quantity' => 1, 'variant_id' => $mine->id])
            ->assertSessionHas('error', 'This product is no longer available.');

        $this->assertSame(2, $mine->fresh()->stock);
        $this->assertSame($other->id, $theirs->store_id);
    }

    public function test_old_size_color_lists_become_variants(): void
    {
        // Back to before the conversion (and every migration after it), with an old product, order and cart
        $conversion = '2026_12_09_000002_convert_old_size_color_lists_to_variants';
        $later = collect(glob(database_path('migrations/*.php')))->map(fn ($f) => basename($f, '.php'))->filter(fn ($name) => $name > $conversion)->count();
        Artisan::call('migrate:rollback', ['--step' => $later + 1]);
        $now = now();
        $productId = DB::table('products')->insertGetId([
            'store_id' => $this->store->id, 'category_id' => $this->category->id, 'name' => 'Old Tee', 'slug' => 'old-tee',
            'price' => 500, 'stock' => 9, 'low_stock_threshold' => 2, 'variants' => json_encode(['sizes' => ['M', 'L'], 'colors' => ['Red']]),
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $orderId = DB::table('orders')->insertGetId([
            'store_id' => $this->store->id, 'order_number' => 'OLD-1', 'customer_name' => 'R', 'phone' => '01712345678', 'address' => 'A',
            'city' => 'Dhaka', 'delivery_zone' => 'inside_dhaka', 'subtotal' => 500, 'total' => 560, 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('order_items')->insert([
            'order_id' => $orderId, 'product_id' => $productId, 'product_name' => 'Old Tee', 'variant' => json_encode(['size' => 'L', 'color' => 'Red']),
            'unit_price' => 500, 'quantity' => 1, 'line_total' => 500, 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('carts')->insert(['store_id' => $this->store->id, 'token' => 'old-cart', 'created_at' => $now, 'updated_at' => $now, 'items' => json_encode([
            "{$productId}-a" => ['product_id' => $productId, 'size' => 'M', 'color' => 'Red', 'quantity' => 2],
            "{$productId}-b" => ['product_id' => $productId, 'size' => 'XL', 'color' => 'Red', 'quantity' => 1], // no such size any more
            "{$this->shirt->id}-c" => ['product_id' => $this->shirt->id, 'size' => 'M', 'color' => null, 'quantity' => 1],
        ])]);

        // Only the conversion: on SQLite the later brands migration rebuilds the products table
        Artisan::call('migrate', ['--path' => 'database/migrations/2026_12_09_000002_convert_old_size_color_lists_to_variants.php']);

        $product = Product::find($productId);
        $this->assertTrue($product->has_variants);
        $this->assertTrue($product->variant_stock_review);
        $this->assertSame(['M / Red', 'L / Red'], $product->variants()->get()->map->label()->all());
        $this->assertSame([9, 0], $product->variants()->pluck('stock')->all()); // all on the first
        $this->assertSame(9, $product->stock);
        $this->assertSame(['Moved to variants', 'From the old size/color list'], $product->stockLogs()->reorder('id')->pluck('note')->all());

        $item = DB::table('order_items')->where('order_id', $orderId)->first();
        $this->assertSame($this->variantOf($product, 'L / Red')->id, (int) $item->variant_id);
        $this->assertSame('L / Red', $item->variant_name);

        $this->assertSame([
            "{$productId}-{$this->variantOf($product, 'M / Red')->id}" => ['product_id' => $productId, 'variant_id' => $this->variantOf($product, 'M / Red')->id, 'quantity' => 2],
            "{$this->shirt->id}-0" => ['product_id' => $this->shirt->id, 'variant_id' => null, 'quantity' => 1],
        ], Cart::firstWhere('token', 'old-cart')->items);

        // The owner sees the notice until the product form is saved
        $this->actingAs($this->admin, 'admin')->get(route('admin.products.edit', $product))->assertSee('Check each variant');
        $this->get(route('admin.stock.index'))->assertSee('Check variant stock');

        Artisan::call('migrate'); // the rest, so later tests have every table
    }
}
