<?php

namespace App\Services\Admin;

use App\Enums\InvoiceStatus;
use App\Enums\StoreStatus;
use App\Exceptions\ServiceException;
use App\Models\Invoice;
use App\Models\Plan;
use App\Tenancy\CurrentStore;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The store owner's side of billing: pick a plan → invoice → send bKash/Nagad/bank payment details.
 * The super admin then checks the payment and marks the invoice paid (SuperAdmin\InvoiceService).
 */
class BillingService
{
    public function __construct(private CurrentStore $store, private PlanLimitService $limits) {}

    /** What the billing page shows at the top: plan, time left and how much of the plan is used */
    public function overview(): array
    {
        $store = $this->store->get()->loadMissing('plan');
        $until = $store->paidUntil();

        return [
            'store' => $store,
            'plan' => $store->status === StoreStatus::Trial ? null : $store->plan,
            'until' => $until,
            'daysLeft' => $until ? (int) ceil(now()->diffInDays($until, false)) : null,
            'graceEnds' => $until?->copy()->addDays(config('lavirax.grace_days')),
            'usage' => $this->limits->usage(),
        ];
    }

    public function plans(): Collection
    {
        return Plan::active()->ordered()->get();
    }

    public function invoices(): Collection
    {
        return Invoice::with('plan:id,name')->latest('id')->get();
    }

    /** The invoice waiting for payment or for review, if any */
    public function openInvoice(): ?Invoice
    {
        return Invoice::whereIn('status', [InvoiceStatus::Unpaid, InvoiceStatus::Pending])->latest('id')->first();
    }

    public function createInvoice(Plan $plan, int $months): Invoice
    {
        if (! $plan->is_active) {
            throw new ServiceException('This plan is not available.');
        }
        if (Invoice::where('status', InvoiceStatus::Pending)->exists()) {
            throw new ServiceException('We are still checking your last payment. You can choose a new plan after that.');
        }

        // Only one unpaid invoice at a time: choosing again replaces it
        Invoice::where('status', InvoiceStatus::Unpaid)->update(['status' => InvoiceStatus::Cancelled]);

        return Invoice::create([
            'plan_id' => $plan->id,
            'number' => $this->newNumber(),
            'months' => $months,
            'amount' => $plan->price_monthly * $months,
            'status' => InvoiceStatus::Unpaid,
        ]);
    }

    /** @param  array{payment_method: string, transaction_id: string, sender: string}  $data */
    public function submitPayment(Invoice $invoice, array $data): void
    {
        if ($invoice->status !== InvoiceStatus::Unpaid) {
            throw new ServiceException('This invoice is not waiting for payment.');
        }

        $invoice->update([
            'payment_method' => $data['payment_method'],
            'transaction_id' => $data['transaction_id'],
            'sender' => $data['sender'],
            'submitted_at' => now(),
            'admin_note' => null,
            'status' => InvoiceStatus::Pending,
        ]);
    }

    public function cancel(Invoice $invoice): void
    {
        if ($invoice->status !== InvoiceStatus::Unpaid) {
            throw new ServiceException('Only an unpaid invoice can be cancelled.');
        }

        $invoice->update(['status' => InvoiceStatus::Cancelled]);
    }

    private function newNumber(): string
    {
        do {
            $number = 'INV-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        } while (Invoice::withoutGlobalScope('store')->where('number', $number)->exists());

        return $number;
    }
}
