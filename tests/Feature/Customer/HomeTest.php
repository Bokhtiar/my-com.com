<?php

namespace Tests\Feature\Customer;

use App\Enums\OfferTag;
use App\Models\Banner;
use App\Models\Category;
use App\Models\NewsletterSubscriber;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    private function product(Category $category, string $name, ?OfferTag $tag, bool $active = true): Product
    {
        return Product::create([
            'category_id' => $category->id, 'name' => $name, 'slug' => str($name)->slug(),
            'price' => 1000, 'discount_price' => 800, 'stock' => 5, 'offer_tag' => $tag, 'is_active' => $active,
        ]);
    }

    public function test_empty_store_shows_welcome_hero(): void
    {
        $this->get('/')->assertOk()->assertSee('Everyday essentials')->assertDontSee('Just For You');
    }

    public function test_landing_shows_banners_categories_and_tagged_sections(): void
    {
        Banner::create(['title' => 'Big Winter Sale', 'image' => 'b.jpg', 'is_active' => true]);
        Banner::create(['title' => 'Hidden Banner', 'image' => 'h.jpg', 'is_active' => false]);

        $shown = Category::create(['name' => 'Shoes', 'slug' => 'shoes']);
        $hidden = Category::create(['name' => 'Secret Cat', 'slug' => 'secret', 'is_active' => false]);

        $this->product($shown, 'Flashy Sneaker', OfferTag::FlashSale);
        $this->product($shown, 'Untagged Sandal', null);
        $this->product($shown, 'Inactive Boot', OfferTag::FlashSale, active: false);
        $this->product($hidden, 'Product In Hidden Category', OfferTag::BestSeller);

        $this->get('/')->assertOk()
            ->assertSee('Big Winter Sale')->assertDontSee('Hidden Banner')
            ->assertSee('Shoes')->assertDontSee('Secret Cat')
            ->assertSee('Flash Sale')->assertSee('Flashy Sneaker')->assertSee('-20%')
            ->assertSee('Just For You')->assertSee('Untagged Sandal')   // every visible product is in "Just For You"
            ->assertDontSee('Inactive Boot')
            ->assertDontSee('Product In Hidden Category')
            ->assertDontSee('Best Seller')   // section is empty, so hidden
            ->assertDontSee('New Arrival');
    }

    public function test_section_shows_at_most_six_newest_products(): void
    {
        $category = Category::create(['name' => 'Shoes', 'slug' => 'shoes']);
        foreach (range(1, 8) as $i) {
            $this->product($category, "Sneaker Model {$i}", OfferTag::NewArrival);
        }

        $this->get('/')->assertViewHas('sections', fn ($sections) => $sections->first()['products']->pluck('name')->all()
            === ['Sneaker Model 8', 'Sneaker Model 7', 'Sneaker Model 6', 'Sneaker Model 5', 'Sneaker Model 4', 'Sneaker Model 3']);
    }

    public function test_flash_sale_countdown_and_hidden_after_it_ends(): void
    {
        $category = Category::create(['name' => 'Shoes', 'slug' => 'shoes']);
        $this->product($category, 'Flashy Sneaker', OfferTag::FlashSale);

        // No end time: section shows without a timer
        $this->get('/')->assertViewHas('flashSale', fn ($f) => $f['ends_at'] === null)->assertDontSee('Ending in');

        $this->store->update(['settings' => ['flash_sale_ends_at' => now()->addHours(5)->toIso8601String()]]);
        $this->get('/')->assertSee('On Sale Now')->assertSee('Ending in');

        $this->store->update(['settings' => ['flash_sale_ends_at' => now()->subMinute()->toIso8601String()]]);
        $this->get('/')->assertViewHas('flashSale', null)->assertDontSee('On Sale Now');
    }

    public function test_newsletter_subscribe(): void
    {
        $this->from('/')->post(route('newsletter.store'), ['email' => 'Rahim@Example.com'])
            ->assertRedirect('/')->assertSessionHas('success', 'Thanks for subscribing! Offers will reach your inbox.');

        $this->post(route('newsletter.store'), ['email' => 'rahim@example.com'])
            ->assertSessionHas('success', 'You are already subscribed.');

        $this->assertSame(['rahim@example.com'], NewsletterSubscriber::pluck('email')->all());

        $this->post(route('newsletter.store'), ['email' => 'not-an-email'])->assertSessionHasErrorsIn('newsletter', 'email');
    }
}
