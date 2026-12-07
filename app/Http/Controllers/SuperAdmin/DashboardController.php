<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\SuperAdmin\DashboardService;
use App\Services\SuperAdmin\InvoiceService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboard, private InvoiceService $invoices) {}

    public function index(): View
    {
        return view('super-admin.dashboard.index', [
            's' => $this->dashboard->summary(),
            'income' => $this->invoices->income(),
            'pendingInvoices' => $this->invoices->pendingCount(),
        ]);
    }
}
