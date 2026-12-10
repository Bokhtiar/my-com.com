<?php

namespace Tests\Feature;

use App\Enums\OfferTag;
use App\Enums\StoreRole;
use App\Models\Brand;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopTemplateTest extends TestCase
{
    use RefreshDatabase;

    private Product $tee;

    protected function setUp(): void
    {
        parent::setUp();
        $category = Category::create(['name' => 'Clothing', 'slug' => 'clothing']);
        $this->tee = $this->withVariants(
            Product::create(['category_id' => $category->id, 'name' => 'Linen Shirt', 'slug' => 'linen-shirt', 'price' => 1200, 'discount_price' => 990, 'offer_tag' => OfferTag::NewArrival]),
            ['Size' => ['M', 'L'], 'Color' => ['Navy', 'Olive']],
            8,
        );
    }

    private function useTemplate(string $template): void
    {
        $this->store->update(['settings' => array_merge($this->store->settings ?? [], ['template' => $template])]);
    }

    public function test_market_is_the_default(): void
    {
        $this->get('/')->assertOk()->assertViewIs('customer.home')->assertSee('Just For You');
    }

    public function test_fashion_store_pages(): void
    {
        $this->useTemplate('fashion');

        $this->get('/')->assertOk()->assertViewIs('templates.fashion.home')
            ->assertSee('Shop by category')->assertSee('New Arrivals')->assertSee('Linen Shirt')
            ->assertSee('title="Navy"', false)->assertSee('fashion', false);

        $this->get(route('products.index', ['category' => 'clothing']))->assertOk()
            ->assertViewIs('templates.fashion.products.index')->assertSee('Linen Shirt');

        $this->get(route('products.show', $this->tee))->assertOk()
            ->assertViewIs('templates.fashion.products.show')->assertSee('Add to cart')->assertSee('Return &amp; exchange', false);

        // Pages the template doesn't have: the Market page inside the Fashion layout
        $this->get(route('cart.index'))->assertOk()->assertViewIs('customer.cart.index')->assertSee('Search our store');
        $this->get(route('account.login'))->assertOk()->assertSee('Search our store');
    }

    public function test_beauty_store_pages(): void
    {
        $this->useTemplate('beauty');
        $brand = Brand::create(['name' => 'Glow Lab', 'slug' => 'glow-lab']);
        $category = Category::firstOrFail();
        $serum = Product::create(['category_id' => $category->id, 'brand_id' => $brand->id, 'name' => 'Vitamin C Serum', 'slug' => 'serum', 'price' => 1000, 'discount_price' => 700, 'stock' => 4]);

        $this->get('/')->assertOk()->assertViewIs('templates.beauty.home')
            ->assertSee('Top Categories')->assertSee('Shop by Budget')
            ->assertSee('Best Offer Brands')->assertSee('Up to 30% off')
            ->assertSee('Best of Clothing')->assertSee('Vitamin C Serum')->assertSee('Add to bag');

        $this->get(route('products.index', ['brand' => 'glow-lab']))->assertOk()
            ->assertViewIs('templates.beauty.products.index')->assertSee('Vitamin C Serum')->assertDontSee('Linen Shirt');

        $this->get(route('products.show', $serum))->assertOk()->assertViewIs('templates.beauty.products.show')
            ->assertSee('Glow Lab')->assertSee('You save');

        // "Add to bag" on a card puts a simple product straight in the cart
        $this->post(route('cart.store'), ['product_id' => $serum->id, 'quantity' => 1])->assertSessionHas('success');
        $this->get(route('cart.index'))->assertViewIs('customer.cart.index')->assertSee('Vitamin C Serum')->assertSee('My bag');
    }

    public function test_market_home_skips_the_beauty_queries(): void
    {
        $this->get('/')->assertViewMissing('brandOffers')->assertViewMissing('categoryRows');
    }

    public function test_fashion_checkout_still_places_an_order(): void
    {
        $this->useTemplate('fashion');
        $variant = $this->variantOf($this->tee, 'M / Navy');

        $this->post(route('cart.store'), ['product_id' => $this->tee->id, 'variant_id' => $variant->id, 'quantity' => 1])->assertSessionHas('success');
        $this->post(route('checkout.details'), [
            'customer_name' => 'Karim', 'phone' => '01712345678', 'address' => 'House 9, Road 2, Banani', 'city' => 'Dhaka', 'delivery_zone' => 'inside_dhaka',
        ])->assertRedirect(route('checkout.confirm'));
        $this->get(route('checkout.confirm'))->assertOk()->assertSee('Search our store');
        $this->post(route('checkout.store'), ['payment_method' => 'cod'])->assertSessionHas('success');
        $this->followingRedirects()->get(route('checkout.complete', OrderItem::sole()->order))->assertSee('Search our store');

        $this->assertSame(1, OrderItem::where('variant_id', $variant->id)->count());
    }

    public function test_owner_picks_and_previews_a_template(): void
    {
        $owner = $this->storeUser();
        $this->actingAs($owner, 'admin');

        $this->get(route('admin.settings.edit'))->assertOk()->assertSee('Fashion Store')->assertSee('?template=fashion', false);

        // Preview: only for this member's session, with a notice
        $this->get('/?template=fashion')->assertViewIs('templates.fashion.home')->assertSee('Previewing the');
        $this->get(route('products.index'))->assertViewIs('templates.fashion.products.index');
        $this->get('/?template=off')->assertViewIs('customer.home');

        $settings = ['name' => $this->store->name, 'theme' => 'sage', 'delivery_inside_dhaka' => 60, 'delivery_outside_dhaka' => 120];
        $this->put(route('admin.settings.update'), $settings + ['template' => 'fashion'])->assertSessionHas('success');
        $this->assertSame('fashion', $this->store->fresh()->setting('template'));

        $this->put(route('admin.settings.update'), $settings + ['template' => 'nope'])->assertSessionHasErrors('template');
    }

    public function test_customers_cannot_preview(): void
    {
        $this->get('/?template=fashion')->assertViewIs('customer.home')->assertDontSee('Previewing the');

        // A member of another shop can't either
        $other = $this->createStore('othershop');
        $this->actingAs($this->storeUser(['email' => 'b@test.com'], StoreRole::Owner, $other), 'admin');
        $this->get('/?template=fashion')->assertViewIs('customer.home');
    }
}
