<?php

namespace Tests\Feature\Admin;

use App\Enums\InvoiceStatus;
use App\Enums\StoreRole;
use App\Enums\StoreStatus;
use App\Models\Plan;
use App\Models\PlatformAdmin;
use App\Models\User;
use App\Notifications\Admin\BillingNotification;
use App\Notifications\Admin\StoreNotification;
use App\Services\Platform\DomainVerifier;
use App\Tenancy\CurrentStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class DomainTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    /** TXT records the fake DNS returns, by name */
    private array $dns = [];

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->owner = $this->storeUser();

        $test = $this;
        $this->app->instance(DomainVerifier::class, new class($test) extends DomainVerifier
        {
            public function __construct(private $test) {}

            protected function txtRecords(string $name): array
            {
                return $this->test->dnsRecords($name);
            }
        });
    }

    public function dnsRecords(string $name): array
    {
        return $this->dns[$name] ?? [];
    }

    private function publishTxt(): void
    {
        $store = $this->store->fresh();
        $this->dns['_lavirax.'.$store->custom_domain] = ['v=spf1 -all', 'lavirax-verify='.$store->domain_token];
    }

    public function test_add_domain_check_dns_and_get_connected(): void
    {
        $this->actingAs($this->owner, 'admin');

        $this->post(route('admin.domain.store'), ['domain' => ' https://www.RahimShop.com/products '])
            ->assertRedirect(route('admin.settings.edit').'#domain');
        $store = $this->store->fresh();
        $this->assertSame('rahimshop.com', $store->custom_domain);
        $this->assertSame(32, strlen($store->domain_token));
        $this->assertFalse($store->hasDomain());

        $this->get(route('admin.settings.edit'))->assertSee('Waiting for DNS')->assertSee('_lavirax.rahimshop.com')->assertSee('lavirax-verify='.$store->domain_token);

        // Not there yet
        $this->post(route('admin.domain.check'))->assertSessionHas('error');
        $this->assertNotNull($this->store->fresh()->domain_checked_at);
        $this->get('http://rahimshop.com/')->assertNotFound();

        $this->publishTxt();
        $this->post(route('admin.domain.check'))->assertSessionHas('success', 'Your domain is connected.');
        $this->assertTrue($this->store->fresh()->hasDomain());
        Notification::assertSentTo($this->owner, StoreNotification::class, fn ($n) => $n->type === 'domain');

        // The shop opens on the domain; shop pages on the subdomain move there, the admin does not
        $this->get('http://rahimshop.com/')->assertOk();
        $this->get('http://www.rahimshop.com/')->assertOk();
        $this->get('http://teststore.localhost:8001/products?sort=new')->assertRedirect('http://rahimshop.com:8001/products?sort=new')->assertStatus(301);
        $this->get('http://teststore.localhost:8001/admin/settings')->assertOk()->assertSee('Connected');
    }

    public function test_scheduled_check_connects_waiting_domains(): void
    {
        $this->store->update(['custom_domain' => 'rahimshop.com', 'domain_token' => 'abc']);
        $other = $this->createStore('other', ['custom_domain' => 'other.com', 'domain_token' => 'xyz']);

        $this->artisan('lavirax:check-domains')->expectsOutput('Connected 0 domain(s).');
        $this->publishTxt();
        $this->artisan('lavirax:check-domains')->expectsOutput('Connected 1 domain(s).');

        $this->assertTrue($this->store->fresh()->hasDomain());
        $this->assertFalse($other->fresh()->hasDomain());
    }

    public function test_validation(): void
    {
        $this->createStore('other', ['custom_domain' => 'taken.com']);
        $this->actingAs($this->owner, 'admin');

        foreach (['', 'nodot', 'bad_domain.com', '-x.com', 'teststore.localhost', 'localhost', 'taken.com', 'www.taken.com'] as $bad) {
            $this->post(route('admin.domain.store'), ['domain' => $bad])->assertSessionHasErrors('domain');
        }
        $this->assertNull($this->store->fresh()->custom_domain);

        $this->post(route('admin.domain.store'), ['domain' => 'shop.rahim.com.bd'])->assertSessionHasNoErrors();
    }

    public function test_plan_without_domain_and_roles(): void
    {
        $starter = Plan::create(['name' => 'Starter', 'slug' => 'starter', 'price_monthly' => 500, 'custom_domain' => false]);
        $this->store->update(['plan_id' => $starter->id, 'status' => StoreStatus::Active, 'plan_ends_at' => now()->addMonth()]);
        $this->actingAs($this->owner, 'admin');

        $this->get(route('admin.settings.edit'))->assertSee('does not include an own domain');
        $this->post(route('admin.domain.store'), ['domain' => 'rahimshop.com'])->assertSessionHas('error');
        $this->assertNull($this->store->fresh()->custom_domain);

        $this->actingAs($this->storeUser(['email' => 'm@test.com'], StoreRole::Manager), 'admin')
            ->post(route('admin.domain.store'), ['domain' => 'x.com'])->assertForbidden();
    }

    public function test_remove_domain(): void
    {
        $this->store->update(['custom_domain' => 'rahimshop.com', 'domain_token' => 'abc', 'domain_verified_at' => now()]);

        $this->actingAs($this->owner, 'admin')->delete(route('admin.domain.destroy'))->assertSessionHas('success');

        $this->assertNull($this->store->fresh()->custom_domain);
        $this->get('http://rahimshop.com/')->assertNotFound();
        $this->get('http://teststore.localhost:8001/')->assertOk();
    }

    public function test_super_admin_marks_connected_and_downgrade_drops_the_domain(): void
    {
        $this->store->update(['custom_domain' => 'rahimshop.com', 'domain_token' => 'abc']);
        $starter = Plan::create(['name' => 'Starter', 'slug' => 'starter', 'price_monthly' => 500, 'custom_domain' => false]);
        $invoice = $this->store->invoices()->create(['plan_id' => $starter->id, 'number' => 'INV-1', 'months' => 1, 'amount' => 500, 'status' => InvoiceStatus::Pending]);

        app(CurrentStore::class)->set(null);
        URL::forceRootUrl('http://localhost:8001');
        $this->actingAs(PlatformAdmin::create(['name' => 'Sami', 'email' => 'sa@test.com', 'password' => 'x']), 'super');

        $this->get(route('super.stores.show', $this->store))->assertSee('is waiting for DNS')->assertSee('Mark connected');
        $this->post(route('super.stores.connect-domain', $this->store))->assertSessionHas('success');
        $this->assertTrue($this->store->fresh()->hasDomain());

        $this->post(route('super.invoices.approve', $invoice));
        $this->assertNull($this->store->fresh()->custom_domain);
        Notification::assertSentTo($this->owner, BillingNotification::class, fn ($n) => str_contains($n->message, 'rahimshop.com was disconnected'));
    }
}
