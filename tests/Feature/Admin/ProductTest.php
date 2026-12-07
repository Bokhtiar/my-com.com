<?php

namespace Tests\Feature\Admin;

use App\Enums\OfferTag;
use App\Enums\StockLogType;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductTest extends TestCase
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

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'category_id' => $this->category->id,
            'name' => 'Cotton Panjabi',
            'price' => 1500,
            'discount_price' => 1200,
            'stock' => 10,
            'low_stock_threshold' => 3,
            'offer_tag' => 'flash_sale',
            'sizes' => 'M, L, , XL, L',
            'colors' => '',
            'is_active' => '1',
        ], $overrides);
    }

    public function test_create_product_with_images_variants_tag_and_opening_stock(): void
    {
        $this->get(route('admin.products.create'))->assertOk();

        $response = $this->post(route('admin.products.store'), $this->payload([
            'images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')],
        ]));

        $product = Product::firstOrFail();
        $response->assertRedirect(route('admin.products.edit', $product))->assertSessionHas('success');

        $this->assertSame('cotton-panjabi', $product->slug);
        $this->assertSame(OfferTag::FlashSale, $product->offer_tag);
        $this->assertSame(['sizes' => ['M', 'L', 'XL']], $product->variants);
        $this->assertSame(10, $product->stock);
        $this->assertCount(2, $product->images);
        $this->assertSame(StockLogType::Add, $product->stockLogs()->first()->type);
        $this->assertSame(10, $product->stockLogs()->first()->quantity);

        $this->get(route('admin.products.index'))->assertOk()->assertSee('Cotton Panjabi')->assertSee('Flash Sale');
        $this->get(route('admin.products.edit', $product))->assertOk()->assertSee('Main');
    }

    public function test_discount_must_be_lower_than_price(): void
    {
        $this->post(route('admin.products.store'), $this->payload(['discount_price' => 2000]))
            ->assertSessionHasErrors('discount_price');
        $this->assertDatabaseCount('products', 0);
    }

    public function test_editing_stock_writes_a_log_and_low_stock_notifies_admin(): void
    {
        $this->post(route('admin.products.store'), $this->payload());
        $product = Product::firstOrFail();

        $this->put(route('admin.products.update', $product), $this->payload(['stock' => 2, 'offer_tag' => '', 'discount_price' => '']))
            ->assertSessionHas('success');

        $product->refresh();
        $this->assertSame(2, $product->stock);
        $this->assertNull($product->offer_tag);
        $this->assertNull($product->discount_price);
        $this->assertSame(-8, $product->stockLogs()->first()->quantity);
        $this->assertSame(1, $this->admin->unreadNotifications()->count());

        $this->get(route('admin.dashboard'))->assertSee('Low stock: Cotton Panjabi');
        $this->post(route('admin.notifications.read-all'));
        $this->assertSame(0, $this->admin->unreadNotifications()->count());
    }

    public function test_set_main_image_and_delete_image(): void
    {
        $this->post(route('admin.products.store'), $this->payload([
            'images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg'), UploadedFile::fake()->image('c.jpg')],
        ]));
        $product = Product::firstOrFail();
        [$a, $b, $c] = $product->images;

        $this->patch(route('admin.products.images.main', [$product, $c]))->assertSessionHas('success');
        $this->assertSame([$c->id, $a->id, $b->id], $product->images()->pluck('id')->all());
        $this->assertTrue($product->fresh()->mainImage->is($c));

        $this->delete(route('admin.products.images.destroy', [$product, $a]))->assertSessionHas('success');
        Storage::disk('public')->assertMissing($a->path);
        $this->assertCount(2, $product->images()->get());
    }

    public function test_image_of_another_product_is_not_found(): void
    {
        $this->post(route('admin.products.store'), $this->payload(['images' => [UploadedFile::fake()->image('a.jpg')]]));
        $this->post(route('admin.products.store'), $this->payload(['name' => 'Other']));
        [$first, $other] = Product::orderBy('id')->get();

        $this->delete(route('admin.products.images.destroy', [$other, $first->images->first()]))->assertNotFound();
    }

    public function test_delete_product_removes_images(): void
    {
        $this->post(route('admin.products.store'), $this->payload(['images' => [UploadedFile::fake()->image('a.jpg')]]));
        $product = Product::firstOrFail();
        $path = $product->images->first()->path;

        $this->delete(route('admin.products.destroy', $product))->assertSessionHas('success');
        $this->assertModelMissing($product);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_filters(): void
    {
        $this->post(route('admin.products.store'), $this->payload(['name' => 'Tagged One']));
        $this->post(route('admin.products.store'), $this->payload(['name' => 'Plain One', 'offer_tag' => '']));

        $this->get(route('admin.products.index', ['tag' => 'none']))->assertSee('Plain One')->assertDontSee('Tagged One');
        $this->get(route('admin.products.index', ['q' => 'Tagged']))->assertSee('Tagged One')->assertDontSee('Plain One');
    }

    public function test_saving_product_form_does_not_undo_orders_placed_meanwhile(): void
    {
        $this->post(route('admin.products.store'), $this->payload(['stock' => 10]));
        $product = Product::firstOrFail();

        // Admin opened the form when stock was 10; then a customer bought 2
        $product->update(['stock' => 8]);

        // Admin only changes the price, the stock field still shows 10
        $this->put(route('admin.products.update', $product), $this->payload(['price' => 1600, 'stock' => 10, 'stock_original' => 10]));
        $this->assertSame(8, $product->fresh()->stock);

        // Admin adds 5 in the form (10 shown → 15): applied as +5 on the real stock
        $this->put(route('admin.products.update', $product), $this->payload(['stock' => 15, 'stock_original' => 10]));
        $this->assertSame(13, $product->fresh()->stock);
    }
}
