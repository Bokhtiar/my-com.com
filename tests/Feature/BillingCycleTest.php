<?php

namespace Tests\Feature;

use App\Enums\StoreStatus;
use App\Models\Plan;
use App\Models\PlatformAuditLog;
use App\Models\User;
use App\Notifications\Admin\BillingNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BillingCycleTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->owner = $this->storeUser();
    }

    private function runBilling(): void
    {
        $this->artisan('lavirax:billing')->assertSuccessful();
    }

    public function test_trial_reminders_are_sent_once_per_step(): void
    {
        $this->store->update(['trial_ends_at' => now()->addDays(10)]);
        $this->runBilling();
        Notification::assertNothingSent();

        $this->store->update(['trial_ends_at' => now()->addDays(3)]);
        $this->runBilling();
        $this->runBilling();
        Notification::assertSentToTimes($this->owner, BillingNotification::class, 1);

        $this->travel(2)->days();
        $this->runBilling();
        Notification::assertSentTo($this->owner, BillingNotification::class, fn ($n) => $n->title === 'Your free trial ends tomorrow');
        Notification::assertSentToTimes($this->owner, BillingNotification::class, 2);
        $this->assertSame(StoreStatus::Trial, $this->store->fresh()->status);
    }

    public function test_ended_trial_becomes_payment_due_then_suspended_after_grace(): void
    {
        $this->store->update(['trial_ends_at' => now()->subHour()]);

        $this->runBilling();
        $this->assertSame(StoreStatus::PastDue, $this->store->fresh()->status);
        Notification::assertSentTo($this->owner, BillingNotification::class, fn ($n) => $n->title === 'Payment due');
        $this->get('/')->assertOk(); // still open during the grace days

        $this->travel(config('lavirax.grace_days') - 1)->days();
        $this->runBilling();
        $this->assertSame(StoreStatus::PastDue, $this->store->fresh()->status);

        $this->travel(1)->days();
        $this->runBilling();
        $this->assertSame(StoreStatus::Suspended, $this->store->fresh()->status);
        $this->assertSame(['reason' => 'not paid'], PlatformAuditLog::sole()->details);
        $this->assertNull(PlatformAuditLog::sole()->platform_admin_id);
        $this->get('/')->assertStatus(503);
    }

    public function test_paid_plan_uses_its_own_end_date(): void
    {
        $plan = Plan::create(['name' => 'Pro', 'slug' => 'pro', 'price_monthly' => 2000]);
        $this->store->update(['status' => StoreStatus::Active, 'plan_id' => $plan->id, 'plan_ends_at' => now()->addDays(20), 'trial_ends_at' => now()->subYear()]);

        $this->runBilling();
        $this->assertSame(StoreStatus::Active, $this->store->fresh()->status);
        Notification::assertNothingSent();

        $this->store->update(['plan_ends_at' => now()->addDay()]);
        $this->runBilling();
        Notification::assertSentTo($this->owner, BillingNotification::class, fn ($n) => $n->title === 'Your Pro plan ends tomorrow');
    }
}
