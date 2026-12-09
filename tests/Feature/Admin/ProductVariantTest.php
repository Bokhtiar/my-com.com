<?php

namespace Tests\Feature\Admin;

use App\Enums\StockLogType;
use App\Exceptions\ServiceException;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Admin\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductVariantTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->admin = $this->storeUser(['name' => 'A', 'email' => 'a@test.com', 'password' => 'x']);
        $this->category = Category::create(['name' => 'Men', 'slug' => 'men']);
        $this->actingAs($this->admin, 'admin');
    }

    /** Size S/M × Color Red/Blue, stock 1…4 in form order */
    private function payload(array $overrides = [], ?array $variants = null): array
    {
        return array_merge([
            'category_id' => $this->category->id,
            'name' => 'T-Shirt',
            'price' => 500,
            'discount_price' => '',
            'low_stock_threshold' => 2,
            'is_active' => '1',
            'has_variants' => '1',
            'options' => [['name' => 'Size', 'values' => 'S, M, s'], ['name' => 'Color', 'values' => 'Red, Blue']],
            'variants' => $variants ?? [
                ['key' => 'size:s|color:red', 'stock' => 1, 'is_active' => '1', 'sku' => 'TS-S-R'],
                ['key' => 'size:s|color:blue', 'stock' => 2, 'is_active' => '1', 'price' => 550],
                ['key' => 'size:m|color:red', 'stock' => 3, 'is_active' => '1', 'price' => 600, 'discount_price' => 450],
                ['key' => 'size:m|color:blue', 'stock' => 4, 'is_active' => '0'],
            ],
        ], $overrides);
    }

    private function createProduct(array $overrides = []): Product
    {
        $this->post(route('admin.products.store'), $this->payload($overrides))->assertSessionHasNoErrors();

        return Product::latest('id')->firstOrFail();
    }

    private function variant(Product $product, string $key): ProductVariant
    {
        return $product->productVariants()->where('option_key', $key)->firstOrFail();
    }

    private function formRows(Product $product, array $changes = []): array
    {
        return $product->productVariants()->get()->map(fn (ProductVariant $v) => array_merge([
            'key' => $v->option_key, 'stock' => $v->stock, 'stock_original' => $v->stock,
            'price' => $v->price, 'discount_price' => $v->discount_price, 'sku' => $v->sku, 'is_active' => $v->is_active ? '1' : '0',
        ], $changes[$v->option_key] ?? []))->all();
    }

    public function test_create_product_with_variants(): void
    {
        $product = $this->createProduct();

        $this->assertTrue($product->has_variants);
        $this->assertSame(['Size', 'Color'], $product->options()->pluck('name')->all());
        $this->assertSame(['S', 'M'], $product->options()->first()->values()->pluck('value')->all()); // "s" was a repeat
        $this->assertSame(['S / Red', 'S / Blue', 'M / Red', 'M / Blue'], $product->productVariants()->get()->map->label()->all());

        // Product stock = active variants only (M / Blue is off)
        $this->assertSame(6, $product->stock);

        $red = $this->variant($product, 'size:s|color:red');
        $this->assertSame(['Size' => 'S', 'Color' => 'Red'], $red->options);
        $this->assertSame('TS-S-R', $red->sku);
        $this->assertSame(500.0, $red->salePrice($product));
        $this->assertSame(550.0, $this->variant($product, 'size:s|color:blue')->salePrice($product));
        $this->assertSame(450.0, $this->variant($product, 'size:m|color:red')->salePrice($product));
        $this->assertSame(600.0, $this->variant($product, 'size:m|color:red')->regularPrice($product));

        // Every variant's opening stock is in the log with its name
        $this->assertSame(4, $product->stockLogs()->count());
        $this->assertSame('S / Red', $product->stockLogs()->where('variant_id', $red->id)->value('variant_name'));

        $this->get(route('admin.products.edit', $product))->assertOk()->assertSee('This product has sizes/colors');
    }

    public function test_variant_price_falls_back_to_the_product_discount(): void
    {
        $product = $this->createProduct(['discount_price' => 400]);

        $this->assertSame(400.0, $this->variant($product, 'size:s|color:red')->salePrice($product));
        $this->assertSame(550.0, $this->variant($product, 'size:s|color:blue')->salePrice($product)); // own price, no own discount
    }

    public function test_editing_keeps_variants_adds_new_ones_and_removes_old(): void
    {
        $product = $this->createProduct();
        $red = $this->variant($product, 'size:s|color:red');
        $blueS = $this->variant($product, 'size:s|color:blue');

        // An order was placed for S / Blue while the form was open
        app(StockService::class)->adjust($product, -1, StockLogType::Order, variant: $blueS);

        // Owner: S / Red 1 → 5, sizes now S, L (M gone, L new)
        $rows = $this->formRows($product->fresh(), ['size:s|color:red' => ['stock' => 5]]);
        $rows[1]['stock_original'] = 2; // the form still showed 2 for S / Blue
        $rows[1]['stock'] = 2;

        $this->put(route('admin.products.update', $product), $this->payload([
            'options' => [['name' => 'Size', 'values' => 'S, L'], ['name' => 'Color', 'values' => 'Red, Blue']],
        ], $rows))->assertSessionHasNoErrors();

        $product->refresh();
        $this->assertSame(['S / Red', 'S / Blue', 'L / Red', 'L / Blue'], $product->productVariants()->get()->map->label()->all());
        $this->assertSame($red->id, $this->variant($product, 'size:s|color:red')->id);
        $this->assertSame(5, $this->variant($product, 'size:s|color:red')->stock);
        $this->assertSame(1, $this->variant($product, 'size:s|color:blue')->stock); // the order is not undone
        $this->assertSame(0, $this->variant($product, 'size:l|color:red')->stock);
        $this->assertSame(6, $product->stock);

        // M / Red had 3: taken out with a log, then deleted (no orders)
        $this->assertSame(-3, $product->stockLogs()->where('variant_name', 'M / Red')->where('note', 'Variant removed')->value('quantity'));
        $this->assertSame(0, ProductVariant::withTrashed()->where('option_key', 'size:m|color:red')->count());
    }

    public function test_a_removed_variant_that_is_in_an_order_is_kept_for_the_order(): void
    {
        $product = $this->createProduct();
        $blueM = $this->variant($product, 'size:m|color:blue');
        $order = Order::create(['order_number' => 'A-1', 'customer_name' => 'R', 'phone' => '01712345678', 'address' => 'Mirpur',
            'city' => 'Dhaka', 'delivery_zone' => 'inside_dhaka', 'subtotal' => 500, 'total' => 560]);
        $item = OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'variant_id' => $blueM->id, 'product_name' => 'T-Shirt',
            'variant_name' => 'M / Blue', 'unit_price' => 500, 'quantity' => 1, 'line_total' => 500]);

        $this->put(route('admin.products.update', $product), $this->payload([
            'options' => [['name' => 'Size', 'values' => 'S'], ['name' => 'Color', 'values' => 'Red, Blue']],
        ], $this->formRows($product)))->assertSessionHasNoErrors();

        $this->assertSoftDeleted($blueM);
        $this->assertTrue($item->fresh()->productVariant->is($blueM));
        $this->assertSame('M / Blue', $item->fresh()->variant_name);

        // Bringing M back restores the same row, with no stock
        $this->put(route('admin.products.update', $product), $this->payload([], $this->formRows($product->fresh())))->assertSessionHasNoErrors();
        $this->assertNotSoftDeleted($blueM);
        $this->assertSame(0, $blueM->fresh()->stock);
    }

    public function test_turning_variants_on_and_off(): void
    {
        $this->post(route('admin.products.store'), $this->payload(['has_variants' => '0', 'stock' => 10]));
        $product = Product::firstOrFail();
        $this->assertSame(10, $product->stock);
        $this->assertSame(0, $product->productVariants()->count());

        // On: the 10 are taken out (logged), variants bring their own
        $this->put(route('admin.products.update', $product), $this->payload(['stock_original' => 10]))->assertSessionHasNoErrors();
        $product->refresh();
        $this->assertTrue($product->has_variants);
        $this->assertSame(-10, $product->stockLogs()->where('note', 'Moved to variants')->value('quantity'));
        $this->assertSame(6, $product->stock);

        // Off: variants and options go, the form's number is the new stock
        $this->put(route('admin.products.update', $product), $this->payload(['has_variants' => '0', 'stock' => 7, 'stock_original' => 0]))
            ->assertSessionHasNoErrors();
        $product->refresh();
        $this->assertFalse($product->has_variants);
        $this->assertSame(7, $product->stock);
        $this->assertSame(0, ProductVariant::withTrashed()->count());
        $this->assertSame(0, $product->options()->count());
    }

    public function test_variant_validation(): void
    {
        $this->post(route('admin.products.store'), $this->payload(['options' => [['name' => 'Size', 'values' => '']]]))
            ->assertSessionHasErrors('options');

        $this->post(route('admin.products.store'), $this->payload(['options' => [['name' => 'Size', 'values' => 'S'], ['name' => 'size', 'values' => 'M']]]))
            ->assertSessionHasErrors('options');

        $many = implode(',', range(1, 11));
        $this->post(route('admin.products.store'), $this->payload(['options' => [['name' => 'A', 'values' => $many], ['name' => 'B', 'values' => $many]]]))
            ->assertSessionHasErrors('options');

        $this->post(route('admin.products.store'), $this->payload([], [['key' => 'size:s|color:red', 'price' => 300, 'discount_price' => 300]]))
            ->assertSessionHasErrors('variants.0.discount_price');

        // Without own price the product's price is the limit
        $this->post(route('admin.products.store'), $this->payload([], [['key' => 'size:s|color:red', 'discount_price' => 500]]))
            ->assertSessionHasErrors('variants.0.discount_price');

        $this->post(route('admin.products.store'), $this->payload([], [['key' => 'size:s|color:red', 'sku' => 'X'], ['key' => 'size:m|color:red', 'sku' => 'x']]))
            ->assertSessionHasErrors('variants');

        $this->assertDatabaseCount('products', 0);
    }

    public function test_sku_is_unique_in_the_store_only(): void
    {
        $this->createProduct();

        $this->post(route('admin.products.store'), $this->payload(['name' => 'Other']))->assertSessionHasErrors('variants');

        // Another shop can use the same SKU
        $this->useStore($this->createStore('othershop'));
        $owner = $this->storeUser(['name' => 'B', 'email' => 'b@test.com', 'password' => 'x']);
        $category = Category::create(['name' => 'Men', 'slug' => 'men']);
        $this->actingAs($owner, 'admin')
            ->post(route('admin.products.store'), $this->payload(['category_id' => $category->id]))
            ->assertSessionHasNoErrors();
    }

    public function test_variant_picture_must_be_of_this_product(): void
    {
        $this->post(route('admin.products.store'), $this->payload(['has_variants' => '0', 'stock' => 1, 'name' => 'Pic',
            'images' => [UploadedFile::fake()->image('a.jpg')]]));
        $other = Product::firstOrFail();
        $product = $this->createProduct();

        $rows = $this->formRows($product, ['size:s|color:red' => ['image_id' => $other->images()->first()->id]]);
        $this->put(route('admin.products.update', $product), $this->payload([], $rows))->assertSessionHasErrors('variants.0.image_id');

        $this->put(route('admin.products.update', $other), $this->payload(['name' => 'Pic', 'options' => [['name' => 'Size', 'values' => 'S']]],
            [['key' => 'size:s', 'stock' => 1, 'is_active' => '1', 'image_id' => $other->images()->first()->id]]))->assertSessionHasNoErrors();
        $this->assertTrue($other->productVariants()->first()->image->is($other->images()->first()));
    }

    public function test_stock_service_needs_a_variant_and_alerts_per_variant(): void
    {
        $product = $this->createProduct();
        $stock = app(StockService::class);

        try {
            $stock->adjust($product, 1, StockLogType::Add);
            $this->fail('A product with variants needs a variant.');
        } catch (ServiceException $e) {
            $this->assertStringContainsString('Choose an option', $e->getMessage());
        }

        $blue = $this->variant($product, 'size:s|color:blue'); // 2 left, alert at 2
        $stock->adjust($product, 5, StockLogType::Add, variant: $blue);
        $this->assertSame(0, $this->admin->unreadNotifications()->count());

        $stock->adjust($product, -5, StockLogType::Order, variant: $blue);
        $stock->adjust($product, -1, StockLogType::Order, variant: $blue);
        $this->assertSame(1, $this->admin->unreadNotifications()->count());
        $this->assertSame('Low stock: T-Shirt (S / Blue)', $this->admin->unreadNotifications()->first()->data['title']);

        $this->expectException(ServiceException::class);
        $stock->adjust($product, -2, StockLogType::Order, variant: $blue);
    }

    public function test_stock_page_shows_and_changes_each_variant(): void
    {
        $product = $this->createProduct();
        $red = $this->variant($product, 'size:s|color:red');

        // S / Red has 1, alert at 2 → the product counts as low
        $this->get(route('admin.stock.index', ['level' => 'low']))->assertOk()->assertSee('T-Shirt')->assertSee('S / Red')->assertSee('TS-S-R');

        $this->post(route('admin.stock.adjust', $product), ['direction' => 'add', 'quantity' => 4, 'variant_id' => $red->id])
            ->assertSessionHas('success', 'T-Shirt (S / Red): stock is now 5.');
        $this->assertSame(5, $red->fresh()->stock);
        $this->assertSame(10, $product->fresh()->stock);

        $this->post(route('admin.stock.adjust', $product), ['direction' => 'add', 'quantity' => 4])->assertSessionHasErrors('variant_id');

        // A variant of another product is not found
        $plain = Product::create(['category_id' => $this->category->id, 'name' => 'Mug', 'slug' => 'mug', 'price' => 1, 'has_variants' => true]);
        $this->post(route('admin.stock.adjust', $plain), ['direction' => 'add', 'quantity' => 1, 'variant_id' => $red->id])->assertNotFound();

        $this->get(route('admin.stock.show', $product))->assertOk()->assertSee('S / Red')->assertSee('Choose variant');
    }
}
