<?php

namespace Tests\Feature\Customer;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    private Product $shirt;

    private Product $mug;

    protected function setUp(): void
    {
        parent::setUp();
        $category = Category::create(['name' => 'Shop', 'slug' => 'shop']);
        $this->shirt = $this->withVariants(Product::create([
            'category_id' => $category->id, 'name' => 'Polo Shirt', 'slug' => 'polo', 'price' => 1000, 'discount_price' => 800,
        ]), ['Size' => ['M', 'L'], 'Color' => ['Red']], 5); // M / Red 3, L / Red 2
        $this->mug = Product::create(['category_id' => $category->id, 'name' => 'Coffee Mug', 'slug' => 'mug', 'price' => 300, 'stock' => 10]);
    }

    private function add(Product $product, int $qty = 1, array $extra = [])
    {
        return $this->from(route('products.show', $product))
            ->post(route('cart.store'), ['product_id' => $product->id, 'quantity' => $qty, ...$extra]);
    }

    /** Items of the visitor's saved cart (the cart lives in the carts table) */
    private function cartItems(): array
    {
        $token = session('cart_token');

        return $token ? (Cart::firstWhere('token', $token)?->items ?? []) : [];
    }

    public function test_add_items_and_see_cart_with_fresh_prices(): void
    {
        $mRed = $this->variantOf($this->shirt, 'M / Red');
        $lRed = $this->variantOf($this->shirt, 'L / Red');

        $this->add($this->shirt, 2, ['variant_id' => $mRed->id])->assertSessionHas('success', 'Added to cart.');
        $this->add($this->shirt, 1, ['variant_id' => $mRed->id]);   // same variant → merged
        $this->add($this->shirt, 1, ['variant_id' => $lRed->id]);   // other size → new line
        $this->add($this->mug, 2, ['variant_id' => $mRed->id]);     // no variants → ignored

        $this->assertSame(["{$this->shirt->id}-{$mRed->id}", "{$this->shirt->id}-{$lRed->id}", "{$this->mug->id}-0"], array_keys($this->cartItems()));
        $this->get(route('cart.index'))->assertOk()
            ->assertSee('M / Red')->assertSee('L / Red')
            ->assertSee('৳3,800');   // 4 × 800 + 2 × 300

        // Header badge counts all items
        $this->get('/')->assertSee('View cart (6)');

        // Price changes in admin show up immediately
        $this->shirt->update(['discount_price' => null]);
        $this->get(route('cart.index'))->assertSee('৳4,600');
    }

    public function test_variant_is_required_when_product_has_options(): void
    {
        $this->add($this->shirt, 1)->assertSessionHas('error', 'Please choose size and color.');

        // A variant of another product, or one that is turned off
        $other = $this->withVariants(Product::create(['category_id' => $this->mug->category_id, 'name' => 'Cap', 'slug' => 'cap', 'price' => 200]), ['Size' => ['S']], 3);
        $this->add($this->shirt, 1, ['variant_id' => $this->variantOf($other, 'S')->id])->assertSessionHas('error', 'This option is no longer available. Please choose again.');
        $this->variantOf($this->shirt, 'M / Red')->update(['is_active' => false]);
        $this->add($this->shirt, 1, ['variant_id' => $this->variantOf($this->shirt, 'M / Red')->id])->assertSessionHas('error');

        // Stock is the variant's own
        $this->add($this->shirt, 3, ['variant_id' => $this->variantOf($this->shirt, 'L / Red')->id])->assertSessionHas('error', 'Only 2 Polo Shirt (L / Red) left in stock.');
        $this->assertSame([], $this->cartItems());
    }

    public function test_cannot_add_more_than_stock(): void
    {
        $this->add($this->mug, 8);
        $this->add($this->mug, 3)->assertSessionHas('error', 'Only 10 Coffee Mug left in stock.');
        $this->mug->update(['stock' => 0]);
        $this->add($this->mug, 1)->assertSessionHas('error', 'Sorry, Coffee Mug is out of stock.');
    }

    public function test_update_and_remove(): void
    {
        $this->add($this->mug, 1);
        $key = array_key_first($this->cartItems());

        $this->patch(route('cart.update', $key), ['quantity' => 4])->assertRedirect(route('cart.index'));
        $this->assertSame(4, $this->cartItems()[$key]['quantity']);

        $this->patch(route('cart.update', $key), ['quantity' => 50])->assertSessionHasErrors('quantity');
        $this->patch(route('cart.update', $key), ['quantity' => 11])->assertSessionHas('error');
        $this->patch(route('cart.update', 'missing-key'), ['quantity' => 1])->assertSessionHas('error');

        $this->delete(route('cart.destroy', $key))->assertSessionHas('success');
        $this->get(route('cart.index'))->assertSee('Your cart is empty');
    }

    public function test_hidden_or_deleted_products_drop_out_of_cart(): void
    {
        $this->add($this->mug, 1);
        $this->add($this->shirt, 1, ['variant_id' => $this->variantOf($this->shirt, 'M / Red')->id]);

        $this->mug->update(['is_active' => false]);
        $this->get(route('cart.index'))->assertDontSee('Coffee Mug')->assertSee('Polo Shirt');
        $this->assertCount(1, $this->cartItems());

        $this->shirt->delete();
        $this->get(route('cart.index'))->assertSee('Your cart is empty');
    }

    public function test_stock_drop_after_adding_blocks_checkout_button(): void
    {
        $this->add($this->mug, 5);
        $this->mug->update(['stock' => 2]);

        $this->get(route('cart.index'))->assertSee('Only 2 left — please reduce the quantity.')
            ->assertSee('Some items are not available');
    }

    public function test_buy_now_goes_to_checkout_without_touching_cart(): void
    {
        $this->add($this->mug, 2);
        $cartBefore = $this->cartItems();

        $this->post(route('buy-now'), ['product_id' => $this->shirt->id, 'quantity' => 1, 'variant_id' => $this->variantOf($this->shirt, 'L / Red')->id])
            ->assertRedirect(route('checkout.index', ['buy_now' => 1]));

        $this->assertSame($cartBefore, $this->cartItems());

        $this->get(route('checkout.index', ['buy_now' => 1]))->assertOk()
            ->assertSee('Polo Shirt')->assertSee('L / Red')->assertDontSee('Coffee Mug')->assertSee('your cart is unchanged');

        $this->get(route('checkout.index'))->assertOk()->assertSee('Coffee Mug')->assertDontSee('Polo Shirt');
    }

    public function test_checkout_with_empty_cart_redirects_back(): void
    {
        $this->from(route('cart.index'))->get(route('checkout.index'))
            ->assertRedirect(route('cart.index'))->assertSessionHas('error', 'Your cart is empty.');
    }

    public function test_cart_survives_session_expiry_through_the_cookie(): void
    {
        $this->add($this->mug, 2);
        $token = session('cart_token');
        $this->assertNotEmpty($token);

        // The visit's response sets a long-lived cart cookie
        $this->get(route('cart.index'))->assertCookie('cart_token', $token)->assertSee('Coffee Mug');

        // Days later: the session is gone, only the browser cookie is left
        $this->flushSession();
        $this->withCookie('cart_token', $token)->get(route('cart.index'))
            ->assertSee('Coffee Mug')
            ->assertCookie('cart_token', $token);   // renewed again
        $this->assertSame($token, session('cart_token'));
    }

    public function test_unknown_or_other_token_gives_empty_cart(): void
    {
        $this->add($this->mug, 1);
        $this->flushSession();

        $this->withCookie('cart_token', 'guessed-token')->get(route('cart.index'))->assertSee('Your cart is empty');
        $this->assertDatabaseCount('carts', 1);
    }

    public function test_cart_row_is_created_only_when_something_is_added(): void
    {
        $this->get('/')->assertOk();
        $this->get(route('cart.index'))->assertOk();
        $this->assertDatabaseCount('carts', 0);
    }
}
