<?php

namespace Tests\Feature\Admin;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BrandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->actingAs($this->storeUser(), 'admin');
    }

    public function test_create_update_and_delete_brand(): void
    {
        $this->get(route('admin.brands.create'))->assertOk();

        $this->post(route('admin.brands.store'), [
            'name' => 'Walton', 'is_active' => '1', 'logo' => UploadedFile::fake()->image('w.png'),
        ])->assertRedirect(route('admin.brands.index'))->assertSessionHas('success');

        $brand = Brand::sole();
        $this->assertSame('walton', $brand->slug);
        Storage::disk('public')->assertExists($brand->logo);
        $this->get(route('admin.brands.index'))->assertSee('Walton');

        $logo = $brand->logo;
        $this->put(route('admin.brands.update', $brand), ['name' => 'Walton BD', 'remove_logo' => '1'])->assertSessionHas('success');
        $brand->refresh();
        $this->assertSame(['walton-bd', null, false], [$brand->slug, $brand->logo, $brand->is_active]);
        Storage::disk('public')->assertMissing($logo);

        // Deleting a brand keeps its products, without the brand
        $category = Category::create(['name' => 'Tech', 'slug' => 'tech']);
        $phone = Product::create(['category_id' => $category->id, 'brand_id' => $brand->id, 'name' => 'Phone', 'slug' => 'phone', 'price' => 100]);
        $this->delete(route('admin.brands.destroy', $brand))->assertSessionHas('success');
        $this->assertNull($phone->fresh()->brand_id);
    }

    public function test_product_form_saves_a_brand_from_this_shop_only(): void
    {
        $category = Category::create(['name' => 'Tech', 'slug' => 'tech']);
        $brand = Brand::create(['name' => 'Walton', 'slug' => 'walton']);
        $data = ['name' => 'Fridge', 'category_id' => $category->id, 'price' => 30000, 'stock' => 3, 'low_stock_threshold' => 1, 'is_active' => '1'];

        $this->get(route('admin.products.create'))->assertSee('Walton');
        $this->post(route('admin.products.store'), $data + ['brand_id' => $brand->id])->assertSessionHas('success');
        $this->assertSame($brand->id, Product::sole()->brand_id);

        $mine = $this->store;
        $this->useStore($this->createStore('othershop'));
        $theirs = Brand::create(['name' => 'Theirs', 'slug' => 'theirs']);
        $this->useStore($mine);
        $this->post(route('admin.products.store'), $data + ['brand_id' => $theirs->id])->assertSessionHasErrors('brand_id');
    }

    public function test_shop_filters_by_brand(): void
    {
        $category = Category::create(['name' => 'Tech', 'slug' => 'tech']);
        $walton = Brand::create(['name' => 'Walton', 'slug' => 'walton']);
        Brand::create(['name' => 'Empty Brand', 'slug' => 'empty']);
        $hidden = Brand::create(['name' => 'Hidden Brand', 'slug' => 'hidden', 'is_active' => false]);
        Product::create(['category_id' => $category->id, 'brand_id' => $walton->id, 'name' => 'Walton Fridge', 'slug' => 'fridge', 'price' => 100, 'stock' => 1]);
        Product::create(['category_id' => $category->id, 'brand_id' => $hidden->id, 'name' => 'Other Fan', 'slug' => 'fan', 'price' => 100, 'stock' => 1]);

        $this->get(route('products.index'))->assertSee('Walton')->assertDontSee('Empty Brand')->assertDontSee('Hidden Brand');
        $this->get(route('products.index', ['brand' => 'walton']))->assertSee('Walton Fridge')->assertDontSee('Other Fan');
        $this->get(route('products.show', 'fridge'))->assertSee('More from Walton');
        $this->get(route('products.show', 'fan'))->assertSee('No brand');
    }
}
