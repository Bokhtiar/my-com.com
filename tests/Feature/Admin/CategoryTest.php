<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->actingAs(Admin::create(['name' => 'A', 'email' => 'a@test.com', 'password' => 'x']), 'admin');
    }

    public function test_create_update_and_delete_category(): void
    {
        $this->get(route('admin.categories.create'))->assertOk();

        $this->post(route('admin.categories.store'), [
            'name' => 'Men Fashion',
            'sort_order' => 2,
            'is_active' => '1',
            'image' => UploadedFile::fake()->image('c.jpg'),
        ])->assertRedirect(route('admin.categories.index'))->assertSessionHas('success');

        $category = Category::firstOrFail();
        $this->assertSame('men-fashion', $category->slug);
        Storage::disk('public')->assertExists($category->image);

        $this->get(route('admin.categories.index'))->assertOk()->assertSee('Men Fashion');

        $oldImage = $category->image;
        $this->put(route('admin.categories.update', $category), [
            'name' => 'Men', 'is_active' => '0', 'remove_image' => '1',
        ])->assertSessionHas('success');

        $category->refresh();
        $this->assertSame('men', $category->slug);
        $this->assertFalse($category->is_active);
        $this->assertNull($category->image);
        Storage::disk('public')->assertMissing($oldImage);

        $this->delete(route('admin.categories.destroy', $category))->assertSessionHas('success');
        $this->assertModelMissing($category);
    }

    public function test_duplicate_names_get_unique_slugs(): void
    {
        $this->post(route('admin.categories.store'), ['name' => 'Shoes']);
        $this->post(route('admin.categories.store'), ['name' => 'Shoes']);
        $this->post(route('admin.categories.store'), ['name' => 'জুতা']);

        // Bangla names are transliterated by Str::slug
        $this->assertSame(['shoes', 'shoes-2', 'juta'], Category::orderBy('id')->pluck('slug')->all());
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $category = Category::create(['name' => 'Bags', 'slug' => 'bags']);
        Product::create(['category_id' => $category->id, 'name' => 'Bag', 'slug' => 'bag', 'price' => 100]);

        $this->from(route('admin.categories.index'))
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('error');

        $this->assertModelExists($category);
    }
}
