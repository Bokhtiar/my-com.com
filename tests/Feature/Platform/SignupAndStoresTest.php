<?php

namespace Tests\Feature\Platform;

use App\Enums\StoreRole;
use App\Enums\StoreStatus;
use App\Http\Middleware\ThrottlePerStore;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Tenancy\CurrentStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SignupAndStoresTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        // These tests start on the main site (localhost)
        app(CurrentStore::class)->set(null);
        URL::forceRootUrl('http://localhost:8001');
    }

    private function signupData(array $overrides = []): array
    {
        return array_merge([
            'store_name' => 'Rahim Fashion',
            'subdomain' => 'rahim-fashion',
            'name' => 'Rahim Uddin',
            'email' => 'Rahim@Example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ], $overrides);
    }

    /** Store-side URL of a one-time entry link, as a path the tests can request on that store */
    private function followEntry(string $link, Store $store): TestResponse
    {
        $this->useStore($store);

        return $this->get(parse_url($link, PHP_URL_PATH));
    }

    public function test_landing_and_signup_pages(): void
    {
        $this->get(route('platform.home'))->assertOk()->assertSee('Your own online shop')->assertSee(route('platform.signup'));
        $this->get(route('platform.signup'))->assertOk()->assertSee('Shop web address');
        $this->get(route('platform.login'))->assertOk();
    }

    public function test_signup_creates_account_store_trial_and_sample_shop(): void
    {
        $response = $this->post(route('platform.signup.store'), $this->signupData());

        $user = User::firstWhere('email', 'rahim@example.com');
        $store = Store::firstWhere('subdomain', 'rahim-fashion');

        $this->assertAuthenticatedAs($user, 'web');
        $this->assertSame('Rahim Fashion', $store->name);
        $this->assertSame(StoreRole::Owner, $user->roleIn($store));
        $this->assertSame(StoreStatus::Trial, $store->status);
        $this->assertTrue($store->trial_ends_at->between(now()->addDays(13), now()->addDays(14)));
        $this->assertSame('rahim@example.com', $store->setting('email'));

        // Sample shop, only in the new store
        $this->assertSame(15, Product::where('store_id', $store->id)->where('is_sample', true)->count());
        $this->assertSame(5, Category::where('store_id', $store->id)->count());
        $this->assertSame(1, Banner::where('store_id', $store->id)->count());
        $this->assertSame(0, Product::where('store_id', $this->store->id)->count());
        $sample = Product::where('store_id', $store->id)->firstWhere('name', 'Classic Cotton T-Shirt');
        // Sizes × colors became variants, the 40 in stock spread over them
        $this->assertTrue($sample->has_variants);
        $this->assertSame(40, $sample->stock);
        $this->assertSame(['M / White', 'M / Black', 'L / White', 'L / Black', 'XL / White', 'XL / Black'], $sample->variants()->get()->map->label()->all());
        $this->assertSame([7, 7, 7, 7, 6, 6], $sample->variants()->pluck('stock')->all());
        $this->assertSame(6, $sample->stockLogs()->count());
        // Pictures point at the shared sample folder (storage/app/public/sample, in git)
        $this->assertSame('sample/product-01.webp', $sample->images()->first()->path);
        $this->assertSame('sample/category-5.webp', Category::where('store_id', $store->id)->firstWhere('name', 'Gadgets')->image);
        $this->assertSame('sample/banner.webp', Banner::where('store_id', $store->id)->first()->image);
        $this->assertFileExists(storage_path('app/public/sample/product-15.webp'));

        // Straight into the new store's setup wizard, already logged in there
        $link = $response->headers->get('Location');
        $this->assertStringStartsWith('http://rahim-fashion.localhost:8001/admin/enter/', $link);
        $this->followEntry($link, $store)->assertRedirect('/admin/welcome');
        $this->assertAuthenticatedAs($user, 'admin');
        $this->get('/admin/welcome')->assertOk()->assertSee('Welcome to Rahim Fashion');

        // The shop is live with the sample products
        $this->get('/')->assertOk()->assertSee('Rahim Fashion')->assertSee('Classic Cotton T-Shirt');
    }

    public function test_signup_validation(): void
    {
        $this->createStore('taken', ['name' => 'Taken Shop']);
        User::create(['name' => 'X', 'email' => 'used@example.com', 'password' => 'x']);
        $this->withoutMiddleware(ThrottlePerStore::class); // many tries in a row on purpose

        $this->post(route('platform.signup.store'), $this->signupData([
            'store_name' => 'Taken Shop', 'subdomain' => 'taken', 'email' => 'used@example.com', 'password_confirmation' => 'nope',
        ]))->assertSessionHasErrors(['store_name', 'subdomain', 'email', 'password']);

        foreach (['ab', '-shop', 'shop-', 'my--shop', 'My Shop', 'www', 'admin', str_repeat('a', 31)] as $bad) {
            $this->post(route('platform.signup.store'), $this->signupData(['subdomain' => $bad]))->assertSessionHasErrors('subdomain');
        }

        $this->assertSame(1, Store::where('subdomain', 'taken')->count());
        $this->assertGuest('web');
    }

    public function test_live_subdomain_check(): void
    {
        $this->createStore('taken');

        $this->getJson(route('platform.signup.check', ['subdomain' => 'Fresh-Shop']))->assertOk()->assertJson(['available' => true, 'subdomain' => 'fresh-shop']);
        $this->getJson(route('platform.signup.check', ['subdomain' => 'taken']))->assertUnprocessable()
            ->assertJsonPath('errors.subdomain.0', 'This address is already taken.');
        $this->getJson(route('platform.signup.check', ['subdomain' => 'admin']))->assertUnprocessable();
    }

    public function test_login_my_stores_and_one_click_into_admin(): void
    {
        $user = User::create(['name' => 'Rahim', 'email' => 'rahim@example.com', 'password' => 'secret123']);
        $this->store->users()->attach($user, ['role' => StoreRole::Manager->value]);
        $other = $this->createStore('someoneelse');

        $this->get(route('platform.stores.index'))->assertRedirect(route('platform.login'));

        $this->post(route('platform.login.store'), ['email' => 'rahim@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post(route('platform.login.store'), ['email' => 'rahim@example.com', 'password' => 'secret123'])
            ->assertRedirect(route('platform.stores.index'));

        $this->get(route('platform.stores.index'))->assertOk()->assertSee('Teststore')->assertSee('Manager')->assertDontSee('Someoneelse');

        // A store the user does not work in cannot be opened
        $this->get(route('platform.stores.open', $other->id))->assertNotFound();

        $link = $this->get(route('platform.stores.open', $this->store->id))->headers->get('Location');
        $this->followEntry($link, $this->store)->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user, 'admin');

        // The link works once
        auth('admin')->logout();
        $this->get(parse_url($link, PHP_URL_PATH))->assertRedirect(route('admin.login'))->assertSessionHas('error');
        $this->assertGuest('admin');
    }

    public function test_entry_link_does_not_work_on_another_store(): void
    {
        $user = User::create(['name' => 'Rahim', 'email' => 'rahim@example.com', 'password' => 'secret123']);
        $this->store->users()->attach($user, ['role' => StoreRole::Owner->value]);
        $this->actingAs($user, 'web');

        $link = $this->get(route('platform.stores.open', $this->store->id))->headers->get('Location');

        $this->followEntry($link, $this->createStore('otherstore'))->assertRedirect(route('admin.login'));
        $this->assertGuest('admin');
    }

    public function test_logged_in_user_opens_another_store(): void
    {
        $this->post(route('platform.signup.store'), $this->signupData());
        URL::forceRootUrl('http://localhost:8001');

        $this->post(route('platform.stores.store'), ['store_name' => 'Rahim Gadgets', 'subdomain' => 'rahim-gadgets'])
            ->assertRedirectContains('http://rahim-gadgets.localhost:8001/admin/enter/');

        $user = User::firstWhere('email', 'rahim@example.com');
        $this->assertSame(['Rahim Fashion', 'Rahim Gadgets'], $user->stores()->orderBy('stores.id')->pluck('name')->all());

        $this->post(route('platform.stores.store'), ['store_name' => 'Rahim Fashion', 'subdomain' => 'rahim-fashion'])
            ->assertSessionHasErrors(['store_name', 'subdomain']);
    }

    public function test_signup_is_rate_limited(): void
    {
        foreach (range(1, 5) as $i) {
            $this->post(route('platform.signup.store'), $this->signupData(['email' => 'bad']));
        }

        $this->post(route('platform.signup.store'), $this->signupData())->assertTooManyRequests();
        $this->assertSame(0, User::count());
    }

    public function test_store_pages_are_not_on_the_main_site_and_platform_pages_not_on_stores(): void
    {
        $this->get('http://localhost:8001/admin')->assertNotFound();
        $this->get($this->store->url('signup'))->assertNotFound();
    }
}
