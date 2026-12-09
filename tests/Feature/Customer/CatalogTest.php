<?php

namespace Tests\Feature\Customer;

use App\Models\Category;
use App\Models\Product;
use App\Services\Admin\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    private Category $shoes;

    protected function setUp(): void
    {
        parent::setUp();
        $this->shoes = Category::create(['name' => 'Shoes', 'slug' => 'shoes']);
    }

    private function product(string $name, float $price, ?float $discount = null, array $extra = []): Product
    {
        return Product::create(array_merge([
            'category_id' => $this->shoes->id, 'name' => $name, 'slug' => str($name)->slug(),
            'price' => $price, 'discount_price' => $discount, 'stock' => 10,
        ], $extra));
    }

    public function test_list_filters_by_category_search_tag_and_price(): void
    {
        $bags = Category::create(['name' => 'Bags', 'slug' => 'bags']);
        $this->product('Runner Shoe', 2000, 900, ['offer_tag' => 'flash_sale']);   // pays 900
        $this->product('Leather Boot', 1500);
        Product::create(['category_id' => $bags->id, 'name' => 'Backpack', 'slug' => 'backpack', 'price' => 1200, 'stock' => 3]);
        $this->product('Hidden Shoe', 100, null, ['is_active' => false]);

        $this->get(route('products.index'))->assertOk()
            ->assertSee('Runner Shoe')->assertSee('Backpack')->assertDontSee('Hidden Shoe');

        $this->get(route('products.index', ['category' => 'bags']))
            ->assertSee('Backpack')->assertDontSee('Runner Shoe');

        $this->get(route('products.index', ['q' => 'boot']))
            ->assertSee('Leather Boot')->assertDontSee('Runner Shoe');

        $this->get(route('products.index', ['tag' => 'flash_sale']))
            ->assertSee('Runner Shoe')->assertDontSee('Leather Boot');

        // Price filter uses the price the customer pays (discount if any)
        $this->get(route('products.index', ['max_price' => 1000]))
            ->assertSee('Runner Shoe')->assertDontSee('Leather Boot')->assertDontSee('Backpack');
    }

    public function test_sort_by_price_and_out_of_stock_last(): void
    {
        $this->product('Mid Item', 500);
        $this->product('Cheap Item', 300);
        $this->product('Pricey Item', 2000, 100);  // pays 100
        $this->product('Sold Out Item', 50, null, ['stock' => 0]);

        $this->get(route('products.index', ['sort' => 'price_asc']))
            ->assertSeeInOrder(['Pricey Item', 'Cheap Item', 'Mid Item', 'Sold Out Item']);
        $this->get(route('products.index', ['sort' => 'price_desc']))
            ->assertSeeInOrder(['Mid Item', 'Cheap Item', 'Pricey Item', 'Sold Out Item']);
    }

    public function test_product_details_and_related(): void
    {
        $product = $this->product('Runner Shoe', 2000, 1500, ['description' => 'Light and comfy']);
        $this->withVariants($product, ['Size' => ['40', '41']], 6);
        $this->product('Trail Shoe', 1800);

        $this->get(route('products.show', $product))->assertOk()
            ->assertSee('Runner Shoe')->assertSee('-25%')->assertSee('You save')
            ->assertSee('Light and comfy')->assertSee('41')
            ->assertSee('Add to Cart')->assertSee('Buy Now')
            ->assertSee('You may also like')->assertSee('Trail Shoe');
    }

    public function test_variant_product_shows_options_and_from_price(): void
    {
        $shoe = $this->withVariants($this->product('Trail Shoe', 2000), ['Size' => ['40', '41', '42'], 'Color' => ['Black']], 4);
        $this->variantOf($shoe, '41 / Black')->update(['price' => 2500]);
        $this->variantOf($shoe, '42 / Black')->update(['is_active' => false]);
        $this->app->make(StockService::class)->syncFromVariants($shoe);

        // Lists: "From" the cheapest active option
        $this->get(route('products.index'))->assertSee('From')->assertSee('৳2,000');

        // Details: a button per value; only active variants go to the page's script
        $page = $this->get(route('products.show', $shoe))->assertOk()
            ->assertSee('Size')->assertSee('Color')->assertSee('Choose size and color')
            ->assertSee('name="variant_id"', false);
        $this->assertStringContainsString((string) $this->variantOf($shoe, '41 / Black')->id, $page->getContent());
        $this->assertStringNotContainsString('"id":'.$this->variantOf($shoe, '42 / Black')->id.',', $page->getContent());

        // Same price for every option: no "From"
        $cap = $this->withVariants($this->product('Plain Cap', 300), ['Size' => ['S', 'M']], 2);
        [$amount, $original, $from] = $cap->load('variants')->listPrice();
        $this->assertSame([300.0, null, false], [$amount, $original, $from]);
    }

    public function test_hidden_product_or_category_gives_404(): void
    {
        $hidden = $this->product('Hidden', 100, null, ['is_active' => false]);
        $this->get(route('products.show', $hidden))->assertNotFound();

        $visible = $this->product('Visible', 100);
        $this->shoes->update(['is_active' => false]);
        $this->get(route('products.show', $visible))->assertNotFound();
    }
}
