<?php

namespace App\Services\Platform;

use App\Enums\StoreStatus;
use App\Models\Store;
use App\Notifications\Admin\BillingNotification;
use App\Services\SuperAdmin\AuditService;
use Illuminate\Support\Facades\Notification;

/**
 * Runs once a day (lavirax:billing). For every store whose trial or paid plan runs out:
 *  - 3 days and 1 day before the end: reminder to the owners
 *  - on the end day: "Payment due" (the shop stays open for config('lavirax.grace_days'))
 *  - after the grace days: suspended (shop closed to customers, admin still opens)
 */
class BillingCycleService
{
    private const REMIND_DAYS = [1, 3];

    public function __construct(private AuditService $audit) {}

    /** @return array{reminded: int, past_due: int, suspended: int} */
    public function run(): array
    {
        $counts = ['reminded' => 0, 'past_due' => 0, 'suspended' => 0];

        Store::whereIn('status', [StoreStatus::Trial, StoreStatus::Active, StoreStatus::PastDue])
            ->with('owners')
            ->each(function (Store $store) use (&$counts) {
                $result = $this->check($store);
                if ($result) {
                    $counts[$result]++;
                }
            });

        return $counts;
    }

    /** What happened to one store: reminded, past_due, suspended or null */
    public function check(Store $store): ?string
    {
        $until = $store->paidUntil();
        if ($until === null) {
            return null;
        }

        $what = $store->plan_id ? 'Your '.$store->plan?->name.' plan' : 'Your free trial';

        if ($store->status === StoreStatus::PastDue) {
            $closesAt = $until->copy()->addDays(config('lavirax.grace_days'));
            if ($closesAt->isFuture()) {
                return null;
            }

            $store->update(['status' => StoreStatus::Suspended]);
            $this->audit->log('store.suspended', $store, ['reason' => 'not paid']);
            $this->notify($store, 'Shop closed', "{$store->name} is closed to customers because no plan was paid. Pay for a plan to open it again right away.");

            return 'suspended';
        }

        if (! $until->isFuture()) {
            $store->update(['status' => StoreStatus::PastDue]);
            $closesAt = $until->copy()->addDays(config('lavirax.grace_days'));
            $this->notify($store, 'Payment due', "{$what} has ended. Your shop stays open until {$closesAt->format('d M Y')}. Choose a plan to keep it open.");

            return 'past_due';
        }

        $daysLeft = (int) ceil(now()->diffInDays($until, false));
        $step = collect(self::REMIND_DAYS)->first(fn ($d) => $daysLeft <= $d);
        $key = $until->toDateString().'|'.$step;

        if ($step === null || $store->setting('billing_reminder') === $key) {
            return null;
        }

        $store->update(['settings' => [...($store->settings ?? []), 'billing_reminder' => $key]]);
        $this->notify($store, $daysLeft <= 1 ? "{$what} ends tomorrow" : "{$what} ends in {$daysLeft} days",
            "It ends on {$until->format('d M Y')}. Choose a plan in Billing so your shop keeps running.");

        return 'reminded';
    }

    private function notify(Store $store, string $title, string $message): void
    {
        Notification::send($store->owners, new BillingNotification($store, $title, $message));
    }
}
