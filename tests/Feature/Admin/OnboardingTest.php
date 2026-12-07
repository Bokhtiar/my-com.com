<?php

namespace Tests\Feature\Admin;

use App\Enums\StoreRole;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Services\Platform\StoreProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OnboardingTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Store $shop;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->owner = User::create(['name' => 'Rahim', 'email' => 'rahim@test.com', 'password' => 'secret123']);
        $this->shop = $this->useStore(app(StoreProvisioningService::class)->create($this->owner, 'Rahim Fashion', 'rahim'));
        $this->actingAs($this->owner, 'admin');
    }

    public function test_wizard_saves_each_step_and_marks_setup_done(): void
    {
        $this->get(route('admin.dashboard'))->assertSee('Finish setting up your shop');
        $this->get(route('admin.onboarding.show'))->assertOk()->assertSee('Welcome to Rahim Fashion');

        $this->put(route('admin.onboarding.update', 1), ['tagline' => 'Cotton panjabi for Eid', 'theme' => 'forest'])
            ->assertRedirect(route('admin.onboarding.show', 2));

        $this->put(route('admin.onboarding.update', 2), [
            'phone' => '01712345678', 'email' => 'Shop@Rahim.com', 'address' => 'Mirpur',
            'delivery_inside_dhaka' => 0, 'delivery_outside_dhaka' => 80,
        ])->assertRedirect(route('admin.onboarding.show', 3));

        $shop = $this->shop->fresh();
        $this->assertSame('Cotton panjabi for Eid', $shop->setting('tagline'));
        $this->assertSame('forest', $shop->setting('theme'));
        $this->assertSame('shop@rahim.com', $shop->setting('email'));
        $this->assertSame(0, $shop->setting('delivery_inside_dhaka'));
        $this->assertSame('Rahim Fashion', $shop->name, 'Steps never touch fields they do not show');
        $this->assertNotNull($shop->setting('onboarded_at'));

        $this->get(route('admin.onboarding.show', 3))->assertOk()->assertSee('Your shop is ready');
        $this->get(route('admin.dashboard'))->assertDontSee('Finish setting up your shop');
    }

    public function test_step_validation_and_skip(): void
    {
        $this->put(route('admin.onboarding.update', 1), ['theme' => 'neon'])->assertSessionHasErrors('theme');
        $this->put(route('admin.onboarding.update', 2), ['delivery_inside_dhaka' => -1])->assertSessionHasErrors(['delivery_inside_dhaka', 'delivery_outside_dhaka']);
        $this->put('/admin/welcome/3', [])->assertMethodNotAllowed(); // only steps 1 and 2 save

        $this->post(route('admin.onboarding.skip'))->assertRedirect(route('admin.dashboard'));
        $this->assertNotNull($this->shop->fresh()->setting('onboarded_at'));
    }

    public function test_staff_cannot_open_the_wizard(): void
    {
        $this->actingAs($this->storeUser(['email' => 's@test.com'], StoreRole::Staff, $this->shop), 'admin');

        $this->get(route('admin.onboarding.show'))->assertForbidden();
        $this->post(route('admin.onboarding.skip'))->assertForbidden();
    }

    public function test_remove_sample_data_keeps_own_products(): void
    {
        $this->get(route('admin.dashboard'))->assertSee('Your shop shows sample products');

        // Owner already added a real product into a sample category
        $clothing = Category::firstWhere('name', 'Clothing');
        $mine = Product::create(['category_id' => $clothing->id, 'name' => 'My Panjabi', 'slug' => 'my-panjabi', 'price' => 1500]);
        $sampleFile = Product::where('is_sample', true)->first()->images()->first()->path;

        $this->delete(route('admin.sample-data.destroy'))->assertSessionHas('success');

        $this->assertSame(['My Panjabi'], Product::pluck('name')->all());
        $this->assertSame(['Clothing'], Category::pluck('name')->all());
        $this->assertFalse($clothing->fresh()->is_sample);
        $this->assertSame(0, Banner::count());
        Storage::disk('public')->assertMissing($sampleFile);
        $this->assertModelExists($mine);

        $this->get(route('admin.dashboard'))->assertDontSee('Your shop shows sample products');
    }

    public function test_removing_samples_does_not_touch_another_store(): void
    {
        $other = app(StoreProvisioningService::class)->create($this->owner, 'Second Shop', 'second');

        $this->delete(route('admin.sample-data.destroy'));

        $all = Product::withoutGlobalScope('store');
        $this->assertSame(0, (clone $all)->where('store_id', $this->shop->id)->count());
        $this->assertSame(6, (clone $all)->where('store_id', $other->id)->count());
    }
}
