<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\RejectInvoiceRequest;
use App\Models\Invoice;
use App\Services\SuperAdmin\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(private InvoiceService $invoices) {}

    public function index(Request $request): View
    {
        return view('super-admin.invoices.index', [
            'invoices' => $this->invoices->paginate($request->query('status')),
            'pending' => $this->invoices->pendingCount(),
        ]);
    }

    public function approve(Invoice $invoice): RedirectResponse
    {
        $this->invoices->approve($invoice);

        return back()->with('success', "{$invoice->number} marked paid. {$invoice->store->name} is on the {$invoice->plan->name} plan.");
    }

    public function reject(RejectInvoiceRequest $request, Invoice $invoice): RedirectResponse
    {
        $this->invoices->reject($invoice, $request->validated('note'));

        return back()->with('success', "{$invoice->number} sent back to the owner.");
    }
}
