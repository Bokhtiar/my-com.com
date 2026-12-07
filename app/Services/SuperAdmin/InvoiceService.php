<?php

namespace App\Services\SuperAdmin;

use App\Enums\InvoiceStatus;
use App\Enums\StoreStatus;
use App\Exceptions\ServiceException;
use App\Models\Invoice;
use App\Notifications\Admin\BillingNotification;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Super admin checks payments: mark paid (store gets its plan) or reject (owner can send again).
 */
class InvoiceService
{
    public function __construct(private AuditService $audit) {}

    public function paginate(?string $status): LengthAwarePaginator
    {
        return Invoice::with(['store:id,name,subdomain', 'plan:id,name', 'reviewer:id,name'])
            ->when(InvoiceStatus::tryFrom((string) $status), fn ($q, $s) => $q->where('status', $s))
            ->orderByRaw("case when status = 'pending' then 0 else 1 end")
            ->latest('id')
            ->paginate(25)
            ->withQueryString();
    }

    public function pendingCount(): int
    {
        return Invoice::where('status', InvoiceStatus::Pending)->count();
    }

    /** Paid money per month, last 6 months, newest first */
    public function income(): Collection
    {
        $paid = Invoice::where('status', InvoiceStatus::Paid)->where('paid_at', '>=', now()->subMonths(5)->startOfMonth())->get(['amount', 'paid_at']);

        return collect(range(0, 5))->map(function ($ago) use ($paid) {
            $month = CarbonImmutable::now()->subMonths($ago)->startOfMonth();
            $rows = $paid->filter(fn ($i) => $i->paid_at->isSameMonth($month));

            return ['month' => $month, 'total' => (float) $rows->sum('amount'), 'count' => $rows->count()];
        });
    }

    /**
     * Payment is real: the store gets the plan for the paid months, starting when its current
     * paid period ends (or today), and is open again if it was past due or suspended.
     */
    public function approve(Invoice $invoice): void
    {
        if ($invoice->status === InvoiceStatus::Paid || $invoice->status === InvoiceStatus::Cancelled) {
            throw new ServiceException("Invoice {$invoice->number} is already {$invoice->status->label()}.");
        }

        $dropped = null;

        DB::transaction(function () use ($invoice, &$dropped) {
            $store = $invoice->store()->lockForUpdate()->first();
            $start = $store->plan_id && $store->plan_ends_at?->isFuture() ? $store->plan_ends_at : now();
            $end = $start->copy()->addMonthsNoOverflow($invoice->months);

            $invoice->update([
                'status' => InvoiceStatus::Paid,
                'paid_at' => now(),
                'reviewed_by' => auth('super')->id(),
                'period_start' => $start,
                'period_end' => $end,
            ]);
            $store->update(['plan_id' => $invoice->plan_id, 'plan_ends_at' => $end, 'status' => StoreStatus::Active]);

            // A plan without own domains: the shop goes back to its subdomain
            if ($store->custom_domain && ! $invoice->plan->custom_domain) {
                $dropped = $store->custom_domain;
                $store->update(['custom_domain' => null, 'domain_token' => null, 'domain_verified_at' => null, 'domain_checked_at' => null]);
            }

            $this->audit->log('invoice.paid', $store, ['invoice' => $invoice->number, 'amount' => (float) $invoice->amount]);
        });

        $store = $invoice->store->fresh();
        Notification::send($store->owners, new BillingNotification($store, 'Payment received',
            "Thank you! {$invoice->plan->name} plan is active until {$store->plan_ends_at->format('d M Y')}."
            .($dropped ? " {$dropped} was disconnected because this plan does not include an own domain." : '')));
    }

    public function reject(Invoice $invoice, string $note): void
    {
        if ($invoice->status !== InvoiceStatus::Pending) {
            throw new ServiceException('Only a payment being checked can be rejected.');
        }

        $invoice->update(['status' => InvoiceStatus::Unpaid, 'admin_note' => $note, 'reviewed_by' => auth('super')->id()]);
        $this->audit->log('invoice.rejected', $invoice->store, ['invoice' => $invoice->number, 'note' => $note]);

        Notification::send($invoice->store->owners, new BillingNotification($invoice->store, 'Payment not found',
            "We could not confirm the payment for {$invoice->number}: {$note}. Please check and send the details again."));
    }
}
