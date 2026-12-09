<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Notifications\Admin\StoreNotification;
use App\Services\ImageService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InfrastructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_throttle_counts_each_store_and_route_separately(): void
    {
        $post = fn () => $this->post(route('newsletter.store'), ['email' => 'bad']);

        foreach (range(1, 5) as $i) {
            $post()->assertSessionHasErrors('email', null, 'newsletter');
        }
        $post()->assertTooManyRequests();

        // Another throttled route on the same store is not blocked by the newsletter form
        $this->post(route('account.login.store'), ['phone' => '01712345678', 'password' => 'x'])->assertSessionHasErrors('phone');

        // Same visitor (same IP) on another shop is not blocked either
        $this->useStore($this->createStore('othershop'));
        $post()->assertSessionHasErrors('email', null, 'newsletter');
    }

    public function test_images_go_to_the_default_disk_in_the_stores_folder(): void
    {
        config(['filesystems.default' => 'public']);
        Storage::fake('public');

        $path = app(ImageService::class)->store(UploadedFile::fake()->image('a.jpg'), 'products');

        $this->assertStringStartsWith("stores/{$this->store->id}/products/", $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_owner_messages_go_through_the_queue_and_new_products_still_work(): void
    {
        $this->assertTrue(is_subclass_of(StoreNotification::class, ShouldQueue::class));

        $category = Category::create(['name' => 'Shop', 'slug' => 'shop']);
        $this->assertSame($this->store->id, Product::create(['category_id' => $category->id, 'name' => 'Mug', 'slug' => 'mug', 'price' => 1])->store_id);
    }
}
