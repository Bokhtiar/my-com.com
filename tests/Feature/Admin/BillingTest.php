<?php

namespace Tests\Feature\Admin;

use App\Enums\InvoiceStatus;
use App\Enums\StoreRole;
use App\Enums\StoreStatus;
use App\Models\Category;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Plan $starter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->storeUser(['name' => 'Rahim']);
        $this->starter = Plan::create(['name' => 'Starter', 'slug' => 'starter', 'price_monthly' => 500, 'max_products' => 2, 'max_staff' => 1, 'sort_order' => 1]);
        Plan::create(['name' => 'Hidden', 'slug' => 'hidden', 'price_monthly' => 1, 'is_active' => false]);
    }

    /** Puts the store on the Starter plan, paid until next month */
    private function onStarter(): void
    {
        $this->store->update(['plan_id' => $this->starter->id, 'plan_ends_at' => now()->addMonth(), 'status' => StoreStatus::Active]);
    }

    public function test_billing_page_shows_trial_and_plans(): void
    {
        $this->actingAs($this->owner, 'admin')->get(route('admin.billing.index'))->assertOk()
            ->assertSee('Free trial')->assertSee('Starter')->assertSee('৳1,500')->assertDontSee('Hidden');
    }

    public function test_choose_plan_and_send_payment(): void
    {
        $this->actingAs($this->owner, 'admin');

        $this->post(route('admin.billing.invoices.store'), ['plan_id' => $this->starter->id, 'months' => 3]);
        $invoice = Invoice::sole();
        $this->assertSame('1500.00', $invoice->amount);
        $this->assertSame(InvoiceStatus::Unpaid, $invoice->status);
        $this->assertStringStartsWith('INV-', $invoice->number);

        $this->get(route('admin.billing.invoices.show', $invoice))->assertOk()->assertSee('bKash')->assertSee($invoice->number);

        // Choosing again replaces the unpaid invoice
        $this->post(route('admin.billing.invoices.store'), ['plan_id' => $this->starter->id, 'months' => 1]);
        $this->assertSame(InvoiceStatus::Cancelled, $invoice->fresh()->status);
        $invoice = Invoice::where('status', InvoiceStatus::Unpaid)->sole();

        $this->post(route('admin.billing.invoices.pay', $invoice), ['payment_method' => 'bkash', 'transaction_id' => 'TRX123', 'sender' => '01711111111'])
            ->assertSessionHas('success');
        $this->assertSame(InvoiceStatus::Pending, $invoice->fresh()->status);

        // While a payment is being checked, no new invoice and no second payment
        $this->post(route('admin.billing.invoices.store'), ['plan_id' => $this->starter->id, 'months' => 1])->assertSessionHas('error');
        $this->post(route('admin.billing.invoices.pay', $invoice), ['payment_method' => 'bkash', 'transaction_id' => 'X', 'sender' => 'Y'])->assertSessionHas('error');
        $this->assertSame(2, Invoice::count());
    }

    public function test_validation(): void
    {
        $hidden = Plan::firstWhere('slug', 'hidden');
        $this->actingAs($this->owner, 'admin');

        $this->post(route('admin.billing.invoices.store'), ['plan_id' => $hidden->id, 'months' => 2])->assertSessionHasErrors(['plan_id', 'months']);

        $invoice = Invoice::create(['plan_id' => $this->starter->id, 'number' => 'INV-1', 'months' => 1, 'amount' => 500]);
        $this->post(route('admin.billing.invoices.pay', $invoice), ['payment_method' => 'paypal'])->assertSessionHasErrors(['payment_method', 'transaction_id', 'sender']);
    }

    public function test_only_owner_sees_billing_and_invoices_stay_in_their_store(): void
    {
        $this->actingAs($this->storeUser(['email' => 'm@test.com'], StoreRole::Manager), 'admin')
            ->get(route('admin.billing.index'))->assertForbidden();

        $other = $this->createStore('other');
        $foreign = $other->invoices()->create(['plan_id' => $this->starter->id, 'number' => 'INV-X', 'months' => 1, 'amount' => 500]);

        $this->actingAs($this->owner, 'admin')->get(route('admin.billing.invoices.show', $foreign))->assertNotFound();
        $this->delete(route('admin.billing.invoices.cancel', $foreign))->assertNotFound();
        $this->assertSame(InvoiceStatus::Unpaid, $foreign->fresh()->status);
    }

    public function test_plan_limits_apply_after_the_trial(): void
    {
        $category = Category::create(['name' => 'Shop', 'slug' => 'shop']);
        $product = fn ($name) => ['category_id' => $category->id, 'name' => $name, 'price' => 100, 'stock' => 1, 'low_stock_threshold' => 1, 'is_active' => 1];
        $this->actingAs($this->owner, 'admin');

        // Trial: no limit
        foreach (['A', 'B', 'C'] as $name) {
            $this->post(route('admin.products.store'), $product($name))->assertSessionHas('success');
        }

        $this->onStarter();
        $this->post(route('admin.products.store'), $product('D'))->assertSessionHas('error');
        $this->assertSame(3, $category->products()->count());

        $this->post(route('admin.staff.invite'), ['email' => 'one@test.com', 'role' => 'staff'])->assertSessionHas('success');
        $this->post(route('admin.staff.invite'), ['email' => 'two@test.com', 'role' => 'staff'])->assertSessionHas('error');

        $this->get(route('admin.billing.index'))->assertSee('3 / 2')->assertSee('1 / 1');
    }

    public function test_banner_when_trial_is_ending_or_payment_due(): void
    {
        $this->actingAs($this->owner, 'admin');
        $this->get(route('admin.orders.index'))->assertDontSee('Choose a plan');

        $this->store->update(['trial_ends_at' => now()->addDays(2)]);
        $this->get(route('admin.orders.index'))->assertSee('Free trial ends in 2 days');

        $this->store->update(['trial_ends_at' => now()->subDay(), 'status' => StoreStatus::PastDue]);
        $this->get(route('admin.orders.index'))->assertSee('Payment due');

        // Staff do not see it
        $this->actingAs($this->storeUser(['email' => 's@test.com'], StoreRole::Staff), 'admin')
            ->get(route('admin.orders.index'))->assertDontSee('Payment due');
    }
}
