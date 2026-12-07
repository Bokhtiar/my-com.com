<?php

namespace Tests\Feature\SuperAdmin;

use App\Enums\InvoiceStatus;
use App\Enums\StoreStatus;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\PlatformAdmin;
use App\Models\PlatformAuditLog;
use App\Models\User;
use App\Notifications\Admin\BillingNotification;
use App\Tenancy\CurrentStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class BillingReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->owner = $this->storeUser(['email' => 'rahim@test.com']);
        $this->plan = Plan::create(['name' => 'Business', 'slug' => 'business', 'price_monthly' => 1000]);

        app(CurrentStore::class)->set(null);
        URL::forceRootUrl('http://localhost:8001');
        $this->actingAs(PlatformAdmin::create(['name' => 'Sami', 'email' => 'sa@test.com', 'password' => 'x']), 'super');
    }

    private function pendingInvoice(int $months = 3): Invoice
    {
        return $this->store->invoices()->create([
            'plan_id' => $this->plan->id, 'number' => 'INV-'.$months, 'months' => $months,
            'amount' => 1000 * $months, 'status' => InvoiceStatus::Pending, 'payment_method' => 'bkash',
            'transaction_id' => 'TRX9', 'sender' => '017', 'submitted_at' => now(),
        ]);
    }

    public function test_mark_paid_gives_the_store_its_plan(): void
    {
        $this->store->update(['status' => StoreStatus::Suspended, 'trial_ends_at' => now()->subDays(20)]);
        $invoice = $this->pendingInvoice();

        $this->get(route('super.invoices.index'))->assertOk()->assertSee('TRX9')->assertSee('Teststore');
        $this->post(route('super.invoices.approve', $invoice))->assertSessionHas('success');

        $invoice->refresh();
        $store = $this->store->fresh();
        $this->assertSame(InvoiceStatus::Paid, $invoice->status);
        $this->assertSame(StoreStatus::Active, $store->status);
        $this->assertSame($this->plan->id, $store->plan_id);
        $this->assertTrue($store->plan_ends_at->isSameDay(now()->addMonthsNoOverflow(3)));
        $this->assertTrue($invoice->period_start->isToday());
        $this->assertSame('invoice.paid', PlatformAuditLog::sole()->action);
        Notification::assertSentTo($this->owner, BillingNotification::class, fn ($n) => $n->title === 'Payment received');

        // The shop is open again
        $this->get($store->url())->assertOk();

        // Renewing early adds to the end of the paid time
        $this->post(route('super.invoices.approve', $second = $this->pendingInvoice(1)));
        $this->assertTrue($this->store->fresh()->plan_ends_at->isSameDay(now()->addMonthsNoOverflow(3)->addMonthsNoOverflow(1)));
        $this->assertTrue($second->fresh()->period_start->isSameDay($store->plan_ends_at));

        $this->post(route('super.invoices.approve', $invoice))->assertSessionHas('error');
    }

    public function test_reject_sends_it_back_to_the_owner(): void
    {
        $invoice = $this->pendingInvoice();

        $this->post(route('super.invoices.reject', $invoice), ['note' => ''])->assertSessionHasErrors('note');
        $this->post(route('super.invoices.reject', $invoice), ['note' => 'TrxID not found'])->assertSessionHas('success');

        $invoice->refresh();
        $this->assertSame(InvoiceStatus::Unpaid, $invoice->status);
        $this->assertSame('TrxID not found', $invoice->admin_note);
        $this->assertNull($this->store->fresh()->plan_id);
        Notification::assertSentTo($this->owner, BillingNotification::class, fn ($n) => str_contains($n->message, 'TrxID not found'));
    }

    public function test_dashboard_income_and_pending_badge(): void
    {
        $this->pendingInvoice();
        $this->post(route('super.invoices.approve', $this->pendingInvoice(2)));

        $this->get(route('super.dashboard'))->assertOk()->assertSee('৳2,000')->assertSee('1 payment to check');
        $this->get(route('super.invoices.index', ['status' => 'paid']))->assertSee('INV-2')->assertDontSee('INV-3');
    }

    public function test_plans_are_edited_and_created(): void
    {
        $this->get(route('super.plans.index'))->assertOk()->assertSee('Business');

        $this->put(route('super.plans.update', $this->plan), [
            'name' => 'Business', 'price_monthly' => 1200, 'max_products' => '', 'max_staff' => 3, 'custom_domain' => '1', 'is_active' => '1',
        ])->assertSessionHas('success');
        $plan = $this->plan->fresh();
        $this->assertSame('1200.00', $plan->price_monthly);
        $this->assertNull($plan->max_products);
        $this->assertSame(3, $plan->max_staff);
        $this->assertTrue($plan->custom_domain);

        $this->post(route('super.plans.store'), ['name' => 'Business', 'price_monthly' => -1])->assertSessionHasErrors(['name', 'price_monthly']);
        $this->post(route('super.plans.store'), ['name' => 'Mega Plan', 'price_monthly' => 5000])->assertSessionHas('success');
        $this->assertSame('mega-plan', Plan::firstWhere('name', 'Mega Plan')->slug);

        // The public pricing page shows active plans
        $this->get(route('platform.pricing'))->assertOk()->assertSee('Mega Plan')->assertSee('৳1,200');
    }
}
