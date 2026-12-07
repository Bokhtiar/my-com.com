<?php

namespace Tests\Feature\Admin;

use App\Enums\StoreRole;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoreSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->owner = $this->storeUser();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Rahim Fashion',
            'tagline' => 'Panjabi and fatua for every occasion',
            'theme' => 'ocean',
            'phone' => '01712345678',
            'email' => 'Hello@RahimFashion.com',
            'address' => 'Mirpur 10, Dhaka',
            'delivery_inside_dhaka' => 50,
            'delivery_outside_dhaka' => 100,
            'facebook' => 'https://facebook.com/rahimfashion',
            'instagram' => '',
            'youtube' => '',
        ], $overrides);
    }

    public function test_owner_saves_settings_and_the_shop_shows_them(): void
    {
        $this->actingAs($this->owner, 'admin')->get(route('admin.settings.edit'))->assertOk()->assertSee('Delivery charge');

        $this->put(route('admin.settings.update'), $this->payload(['logo' => UploadedFile::fake()->image('logo.png', 200, 200)]))
            ->assertRedirect(route('admin.settings.edit'))->assertSessionHas('success');

        $store = $this->store->fresh();
        $this->assertSame('Rahim Fashion', $store->name);
        $this->assertSame('hello@rahimfashion.com', $store->setting('email'));
        $this->assertSame(50, $store->setting('delivery_inside_dhaka'));
        $this->assertStringStartsWith("stores/{$store->id}/logo/", $store->setting('logo'));
        Storage::disk('public')->assertExists($store->setting('logo'));

        $this->get(route('home'))->assertOk()
            ->assertSee('Rahim Fashion')
            ->assertSee('Panjabi and fatua for every occasion')
            ->assertSee('01712345678')
            ->assertSee('Mirpur 10, Dhaka')
            ->assertSee('https://facebook.com/rahimfashion')
            ->assertDontSee('>Instagram<', false)
            ->assertSee(Storage::url($store->setting('logo')))
            ->assertSee('--color-primary-600:#245f8f', false);
    }

    public function test_new_delivery_charge_is_used_at_checkout(): void
    {
        $this->actingAs($this->owner, 'admin')->put(route('admin.settings.update'), $this->payload());

        $category = Category::create(['name' => 'Shop', 'slug' => 'shop']);
        $product = Product::create(['category_id' => $category->id, 'name' => 'Mug', 'slug' => 'mug', 'price' => 300, 'stock' => 5]);

        $this->post(route('cart.store'), ['product_id' => $product->id, 'quantity' => 1]);
        $this->post(route('checkout.details'), [
            'customer_name' => 'Rahim', 'phone' => '01712345678', 'delivery_zone' => 'outside_dhaka',
            'city' => 'Sylhet', 'address' => 'Zindabazar',
        ]);
        $this->post(route('checkout.store'), ['payment_method' => 'cod']);

        $order = Order::sole();
        $this->assertSame('100.00', $order->delivery_charge);
        $this->assertSame('400.00', $order->total);
    }

    public function test_default_theme_adds_no_override_and_logo_can_be_removed(): void
    {
        $this->actingAs($this->owner, 'admin')
            ->put(route('admin.settings.update'), $this->payload(['theme' => 'sage', 'logo' => UploadedFile::fake()->image('l.png')]));
        $logo = $this->store->fresh()->setting('logo');

        $this->get(route('home'))->assertDontSee('--color-primary-600', false);

        $this->put(route('admin.settings.update'), $this->payload(['theme' => 'sage', 'remove_logo' => '1']));
        $this->assertNull($this->store->fresh()->setting('logo'));
        Storage::disk('public')->assertMissing($logo);
    }

    public function test_validation(): void
    {
        $this->createStore('taken', ['name' => 'Taken Shop']);
        $this->actingAs($this->owner, 'admin');

        $this->put(route('admin.settings.update'), $this->payload(['name' => 'Taken Shop']))
            ->assertSessionHasErrors(['name' => 'Another shop already uses this name.']);
        $this->put(route('admin.settings.update'), $this->payload([
            'theme' => 'neon', 'delivery_inside_dhaka' => -5, 'facebook' => 'javascript:alert(1)', 'email' => 'nope',
        ]))->assertSessionHasErrors(['theme', 'delivery_inside_dhaka', 'facebook', 'email']);

        // Keeping its own name is fine
        $this->put(route('admin.settings.update'), $this->payload(['name' => 'Teststore']))->assertSessionHasNoErrors();
    }

    public function test_only_owner_can_change_settings(): void
    {
        $manager = $this->storeUser(['email' => 'm@test.com'], StoreRole::Manager);
        $this->actingAs($manager, 'admin');

        $this->get(route('admin.settings.edit'))->assertForbidden();
        $this->put(route('admin.settings.update'), $this->payload())->assertForbidden();
        $this->assertSame('Teststore', $this->store->fresh()->name);
    }

    public function test_one_stores_settings_never_show_in_another_store(): void
    {
        $this->actingAs($this->owner, 'admin')->put(route('admin.settings.update'), $this->payload());

        $this->useStore($this->createStore('plainshop'));
        $this->get(route('home'))->assertOk()
            ->assertSee('Plainshop')
            ->assertDontSee('01712345678')
            ->assertDontSee('Mirpur 10, Dhaka')
            ->assertDontSee('--color-primary-600', false)
            ->assertSee(config('shop.tagline'));

        $this->assertSame('Rahim Fashion', $this->owner->stores()->first()->name);
    }
}
