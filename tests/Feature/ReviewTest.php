<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private Product $mug;

    private Customer $karim;

    protected function setUp(): void
    {
        parent::setUp();
        $category = Category::create(['name' => 'Kitchen', 'slug' => 'kitchen']);
        $this->mug = Product::create(['category_id' => $category->id, 'name' => 'Coffee Mug', 'slug' => 'mug', 'price' => 300, 'stock' => 30]);
        $this->karim = Customer::create(['name' => 'Karim Mia', 'phone' => '01712345678', 'password' => 'secret123']);
    }

    private function order(Customer $customer, OrderStatus $status, int $quantity = 1): Order
    {
        $order = Order::create([
            'customer_id' => $customer->id, 'order_number' => 'O-'.uniqid(), 'customer_name' => $customer->name, 'phone' => $customer->phone,
            'address' => 'House 9, Banani', 'city' => 'Dhaka', 'delivery_zone' => 'inside_dhaka', 'subtotal' => 300, 'total' => 360,
            'status' => $status,
        ]);
        $order->items()->create([
            'product_id' => $this->mug->id, 'product_name' => 'Coffee Mug', 'unit_price' => 300, 'quantity' => $quantity, 'line_total' => 300 * $quantity,
        ]);

        return $order;
    }

    private function review(int $rating = 5, ?Customer $customer = null)
    {
        return $this->actingAs($customer ?? $this->karim, 'customer')
            ->post(route('products.reviews.store', $this->mug), ['rating' => $rating, 'comment' => 'Nice mug']);
    }

    public function test_only_customers_with_a_delivered_order_can_review_once(): void
    {
        // Guest: sent to log in
        $this->post(route('products.reviews.store', $this->mug), ['rating' => 5])->assertRedirect(route('account.login'));

        // Not delivered yet
        $this->order($this->karim, OrderStatus::Shipped);
        $this->review()->assertSessionHas('error', 'You can review this product after your order is delivered.');
        $this->get(route('products.show', $this->mug))->assertSee('once your order is delivered');

        $this->order($this->karim, OrderStatus::Delivered);
        $this->get(route('products.show', $this->mug))->assertSee('Write a review');

        $this->review(4)->assertRedirect()->assertSessionHas('success');
        $review = Review::sole();
        $this->assertSame([4, 'Karim Mia', ReviewStatus::Pending], [$review->rating, $review->name, $review->status]);

        // Pending: not shown, not counted
        $this->get(route('products.show', $this->mug))->assertSee('it will show once the shop approves it')->assertDontSee('Nice mug');
        $this->assertSame(0, $this->mug->fresh()->rating_count);

        $this->review()->assertSessionHas('error', 'You have already reviewed this product.');
        $this->assertSame(1, Review::count());
    }

    public function test_rating_must_be_one_to_five(): void
    {
        $this->order($this->karim, OrderStatus::Delivered);
        $this->review(0)->assertSessionHasErrorsIn('review', 'rating');
        $this->review(6)->assertSessionHasErrorsIn('review', 'rating');
        $this->assertSame(0, Review::count());
    }

    public function test_admin_approves_and_hides_and_the_rating_follows(): void
    {
        $rahim = Customer::create(['name' => 'Rahim', 'phone' => '01800000000', 'password' => 'secret123']);
        $this->order($this->karim, OrderStatus::Delivered);
        $this->order($rahim, OrderStatus::Delivered);
        $this->review(5);
        $this->review(2, $rahim);
        [$five, $two] = Review::orderBy('id')->get()->all();

        $this->actingAs($this->storeUser(), 'admin');
        $this->get(route('admin.reviews.index', ['status' => 'pending']))->assertOk()->assertSee('Karim Mia')->assertSee('Rahim');

        $this->patch(route('admin.reviews.status', $five), ['status' => 'approved'])->assertSessionHas('success', 'Review Approved.');
        $this->patch(route('admin.reviews.status', $two), ['status' => 'approved']);
        $this->assertSame([3.5, 2], [$this->mug->fresh()->rating_avg, $this->mug->fresh()->rating_count]);

        $this->get(route('products.show', $this->mug))->assertSee('Nice mug')->assertSee('3.5')
            ->assertViewHas('ratingBreakdown', [5 => 1, 4 => 0, 3 => 0, 2 => 1, 1 => 0]);

        $this->patch(route('admin.reviews.status', $two), ['status' => 'hidden']);
        $this->assertSame([5.0, 1], [$this->mug->fresh()->rating_avg, $this->mug->fresh()->rating_count]);

        $this->delete(route('admin.reviews.destroy', $five))->assertSessionHas('success');
        $this->assertSame([0.0, 0], [$this->mug->fresh()->rating_avg, $this->mug->fresh()->rating_count]);

        $this->patch(route('admin.reviews.status', $two), ['status' => 'nope'])->assertSessionHasErrors('status');
    }

    public function test_reviews_stay_in_their_shop(): void
    {
        $this->order($this->karim, OrderStatus::Delivered);
        $this->review();
        $review = Review::sole();

        $this->useStore($this->createStore('othershop'));
        $this->actingAs($this->storeUser(['email' => 'b@test.com']), 'admin');
        $this->get(route('admin.reviews.index'))->assertOk()->assertDontSee('Karim Mia');
        $this->patch(route('admin.reviews.status', $review), ['status' => 'approved'])->assertNotFound();
    }

    public function test_cards_show_rating_and_sold_count(): void
    {
        $this->order($this->karim, OrderStatus::Delivered, 3);
        $this->order($this->karim, OrderStatus::Cancelled, 5);   // cancelled orders don't count
        $this->forceFillRating(4.5);

        $this->get(route('products.index'))->assertSee('3 sold')->assertSee('(12)')
            ->assertSee('4.5 out of 5 stars', false);

        $this->get(route('products.index', ['sort' => 'popular']))->assertOk();
        $this->get(route('products.index', ['sort' => 'rating', 'rating' => 4]))->assertSee('Coffee Mug');
        $this->forceFillRating(3.9);
        $this->get(route('products.index', ['rating' => 4]))->assertDontSee('Coffee Mug');
        $this->get(route('products.index', ['rating' => 9]))->assertSee('Coffee Mug');   // not a filter value: ignored
    }

    private function forceFillRating(float $average): void
    {
        $this->mug->forceFill(['rating_avg' => $average, 'rating_count' => 12])->save();
    }
}
