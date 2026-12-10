<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WishlistAndCompareTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    private Product $phone;

    private Product $watch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->category = Category::create(['name' => 'Gadgets', 'slug' => 'gadgets']);
        $this->phone = $this->product('Galaxy Phone', 25000);
        $this->watch = $this->product('Smart Watch', 4000);
    }

    private function product(string $name, int $price, bool $active = true): Product
    {
        return Product::create(['category_id' => $this->category->id, 'name' => $name, 'slug' => str($name)->slug(), 'price' => $price, 'stock' => 5, 'is_active' => $active]);
    }

    private function customer(): Customer
    {
        return Customer::create(['name' => 'Karim', 'phone' => '01712345678', 'password' => 'secret123']);
    }

    public function test_customer_saves_and_removes_products(): void
    {
        $this->actingAs($this->customer(), 'customer');

        $this->from(route('products.index'))->post(route('wishlist.toggle', $this->phone))
            ->assertRedirect(route('products.index'))->assertSessionHas('success', '"Galaxy Phone" saved to your wishlist.');
        $this->post(route('wishlist.toggle', $this->watch));

        $this->get(route('wishlist.index'))->assertOk()->assertSee('Galaxy Phone')->assertSee('Smart Watch')->assertSee('2 saved products');

        $this->post(route('wishlist.toggle', $this->phone))->assertSessionHas('success', '"Galaxy Phone" removed from your wishlist.');
        $this->delete(route('wishlist.destroy', $this->watch->id))->assertSessionHas('success');
        $this->assertSame(0, Wishlist::count());
    }

    public function test_guest_heart_is_saved_after_login(): void
    {
        $customer = $this->customer();

        $this->get(route('wishlist.index'))->assertRedirect(route('account.login'));
        $this->from(route('products.show', $this->phone))->post(route('wishlist.toggle', $this->phone))->assertRedirect(route('account.login'));

        $this->post(route('account.login.store'), ['phone' => '01712345678', 'password' => 'secret123'])
            ->assertRedirect(route('products.show', $this->phone));
        $this->assertSame([$this->phone->id], $customer->wishlist()->pluck('product_id')->all());
    }

    public function test_hidden_products_drop_out_and_wishlists_stay_in_their_shop(): void
    {
        $customer = $this->customer();
        $this->actingAs($customer, 'customer');
        $this->post(route('wishlist.toggle', $this->phone));
        $this->phone->update(['is_active' => false]);

        $this->get(route('wishlist.index'))->assertViewHas('products', fn ($products) => $products->isEmpty());
        $this->post(route('wishlist.toggle', $this->phone))->assertNotFound();

        // Another shop can't reach this shop's product
        $this->useStore($this->createStore('othershop'));
        $this->post(route('wishlist.toggle', $this->watch))->assertNotFound();
    }

    public function test_compare_side_by_side_without_login(): void
    {
        $this->post(route('compare.toggle', $this->phone))->assertSessionHas('success', '"Galaxy Phone" added to compare (1/4).');
        $this->post(route('compare.toggle', $this->watch));

        $this->get(route('compare.index'))->assertOk()
            ->assertSee('Galaxy Phone')->assertSee('Smart Watch')
            ->assertSee('৳25,000')->assertSee('Availability')
            ->assertViewHas('rows', fn ($rows) => $rows['Category'] === ['Gadgets', 'Gadgets']);

        $this->post(route('compare.toggle', $this->phone))->assertSessionHas('success', '"Galaxy Phone" removed from compare.');
        $this->delete(route('compare.clear'));
        $this->get(route('compare.index'))->assertSee('Nothing to compare yet');
    }

    public function test_compare_holds_at_most_four_and_only_this_shops_products(): void
    {
        foreach (['A', 'B', 'C'] as $letter) {
            $this->post(route('compare.toggle', $this->product("Item {$letter}", 100)));
        }
        $this->post(route('compare.toggle', $this->phone));
        $this->post(route('compare.toggle', $this->watch))->assertSessionHas('error', 'You can compare up to 4 products. Remove one first.');

        $this->delete(route('compare.clear'));
        $hidden = $this->product('Hidden Thing', 100, active: false);
        $this->post(route('compare.store'), ['product_ids' => [$this->phone->id, $hidden->id, 999]])->assertRedirect(route('compare.index'));
        $this->assertSame([$this->phone->id], session('compare'));
    }

    public function test_electronics_template_shows_hearts_compare_and_counts(): void
    {
        $this->store->update(['settings' => ['template' => 'electronics']]);
        $this->actingAs($this->customer(), 'customer');
        $this->post(route('wishlist.toggle', $this->phone));
        $this->post(route('compare.toggle', $this->watch));

        $this->get('/')->assertOk()->assertViewIs('templates.electronics.home')
            ->assertSee('Featured products')->assertSee('Compare side by side')
            ->assertSee('Remove from wishlist')->assertSee('Remove from compare')
            ->assertSee('1 product to compare');

        $this->get(route('products.index'))->assertViewIs('templates.electronics.products.index')->assertSee('Galaxy Phone');
        $this->get(route('products.show', $this->phone))->assertViewIs('templates.electronics.products.show')
            ->assertSee('Specifications')->assertSee('Saved');
        $this->get(route('compare.index'))->assertViewIs('customer.compare.index')->assertSee('Smart Watch');
    }
}
