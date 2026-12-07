<?php

namespace Tests\Feature\SuperAdmin;

use App\Enums\StoreRole;
use App\Enums\StoreStatus;
use App\Models\PlatformAdmin;
use App\Models\PlatformAuditLog;
use App\Models\Store;
use App\Models\User;
use App\Tenancy\CurrentStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SuperAdminTest extends TestCase
{
    use RefreshDatabase;

    private PlatformAdmin $admin;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->storeUser(['name' => 'Rahim', 'email' => 'rahim@test.com']);
        $this->admin = PlatformAdmin::create(['name' => 'Support Sami', 'email' => 'lavirax@superadmin.com', 'password' => 'secret123']);

        app(CurrentStore::class)->set(null);
        URL::forceRootUrl('http://localhost:8001');
    }

    public function test_login_is_separate_from_store_users(): void
    {
        $this->get(route('super.dashboard'))->assertRedirect(route('super.login'));

        // A store owner's account is not a super admin
        $this->post(route('super.login.store'), ['email' => 'rahim@test.com', 'password' => 'x'])->assertSessionHasErrors('email');
        $this->assertGuest('super');

        $this->post(route('super.login.store'), ['email' => 'lavirax@superadmin.com', 'password' => 'secret123'])
            ->assertRedirect(route('super.dashboard'));
        $this->assertAuthenticatedAs($this->admin, 'super');
        $this->assertSame('admin.login', PlatformAuditLog::sole()->action);

        // Logged in on the platform as a store user does not open the super admin
        auth('super')->logout();
        $this->actingAs($this->owner, 'web')->get(route('super.dashboard'))->assertRedirect(route('super.login'));
    }

    public function test_dashboard_and_store_list(): void
    {
        $this->createStore('second', ['name' => 'Second Shop', 'status' => StoreStatus::Suspended]);
        $this->actingAs($this->admin, 'super');

        $this->get(route('super.dashboard'))->assertOk()->assertSee('Platform overview')->assertSee('Teststore')->assertSee('Second Shop');

        $this->get(route('super.stores.index'))->assertOk()->assertSee('Teststore')->assertSee('rahim@test.com');
        $this->get(route('super.stores.index', ['status' => 'suspended']))->assertSee('Second Shop')->assertDontSee('Teststore');
        $this->get(route('super.stores.index', ['q' => 'rahim@test']))->assertSee('Teststore')->assertDontSee('Second Shop');

        $this->get(route('super.stores.show', $this->store))->assertOk()->assertSee('Rahim')->assertSee('Owner');
    }

    public function test_suspend_activate_and_extend_trial_are_logged(): void
    {
        $this->actingAs($this->admin, 'super');

        $this->post(route('super.stores.suspend', $this->store), ['reason' => 'unpaid'])->assertSessionHas('success');
        $this->assertSame(StoreStatus::Suspended, $this->store->fresh()->status);
        $this->get($this->store->url())->assertStatus(503);

        $this->post(route('super.stores.suspend', $this->store))->assertSessionHas('error');

        $this->post(route('super.stores.activate', $this->store))->assertSessionHas('success');
        $this->assertSame(StoreStatus::Trial, $this->store->fresh()->status, 'Trial still running');

        $this->store->update(['trial_ends_at' => now()->subDays(3), 'status' => StoreStatus::Suspended]);
        $this->post(route('super.stores.extend-trial', $this->store), ['days' => 10])->assertSessionHas('success');
        $store = $this->store->fresh();
        $this->assertSame(StoreStatus::Trial, $store->status);
        $this->assertTrue($store->trial_ends_at->isSameDay(now()->addDays(10)), 'Counted from today when the trial already ended');

        $this->post(route('super.stores.extend-trial', $this->store), ['days' => 0])->assertSessionHasErrors('days');

        $this->assertSame(
            ['store.suspended', 'store.activated', 'store.trial_extended'],
            PlatformAuditLog::orderBy('id')->pluck('action')->all(),
        );
        $this->assertSame(['reason' => 'unpaid'], PlatformAuditLog::firstWhere('action', 'store.suspended')->details);
        $this->get(route('super.audit.index'))->assertOk()->assertSee('Store trial extended')->assertSee('Support Sami');
    }

    public function test_login_as_owner_opens_the_store_admin_with_a_banner(): void
    {
        $this->actingAs($this->admin, 'super');

        $link = $this->post(route('super.stores.login-as-owner', $this->store))->headers->get('Location');
        $this->assertStringStartsWith($this->store->url('admin/enter/'), $link);
        $this->assertSame(['owner' => 'rahim@test.com'], PlatformAuditLog::firstWhere('action', 'store.login_as_owner')->details);

        $this->useStore($this->store);
        $this->get(parse_url($link, PHP_URL_PATH))->assertRedirect('/admin');
        $this->assertAuthenticatedAs($this->owner, 'admin');
        $this->get('/admin')->assertOk()->assertSee('support (Support Sami) is viewing this store as Rahim', false);
    }

    public function test_store_with_no_owner(): void
    {
        $empty = $this->createStore('empty');
        $this->actingAs($this->admin, 'super')
            ->from(route('super.stores.show', $empty))
            ->post(route('super.stores.login-as-owner', $empty))
            ->assertSessionHas('error', 'This store has no owner.');
    }

    public function test_store_side_has_no_super_admin(): void
    {
        $this->get($this->store->url('platform'))->assertNotFound();
        $this->assertTrue(Store::count() > 0);
        $this->assertNull($this->owner->roleIn($this->createStore('x')));
        $this->assertSame(StoreRole::Owner, $this->owner->roleIn($this->store));
    }
}
