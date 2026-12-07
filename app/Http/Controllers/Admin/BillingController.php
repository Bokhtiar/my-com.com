<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChoosePlanRequest;
use App\Http\Requests\Admin\SubmitPaymentRequest;
use App\Models\Invoice;
use App\Models\Plan;
use App\Services\Admin\BillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function __construct(private BillingService $billing) {}

    public function index(): View
    {
        return view('admin.billing.index', [
            ...$this->billing->overview(),
            'plans' => $this->billing->plans(),
            'invoices' => $this->billing->invoices(),
            'openInvoice' => $this->billing->openInvoice(),
        ]);
    }

    public function store(ChoosePlanRequest $request): RedirectResponse
    {
        $invoice = $this->billing->createInvoice(Plan::findOrFail($request->validated('plan_id')), (int) $request->validated('months'));

        return redirect()->route('admin.billing.invoices.show', $invoice)->with('success', "Invoice {$invoice->number} is ready. Pay and send the details below.");
    }

    public function show(Invoice $invoice): View
    {
        return view('admin.billing.invoice', ['invoice' => $invoice->load('plan')]);
    }

    public function pay(SubmitPaymentRequest $request, Invoice $invoice): RedirectResponse
    {
        $this->billing->submitPayment($invoice, $request->validated());

        return back()->with('success', 'Thanks! We will check your payment and activate the plan soon.');
    }

    public function cancel(Invoice $invoice): RedirectResponse
    {
        $this->billing->cancel($invoice);

        return redirect()->route('admin.billing.index')->with('success', "Invoice {$invoice->number} cancelled.");
    }
}
