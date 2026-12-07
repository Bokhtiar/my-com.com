<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\DashboardService;
use App\Services\Admin\SampleDataService;
use App\Services\Admin\StoreSettingsService;
use App\Tenancy\CurrentStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private DashboardService $dashboard,
        private StoreSettingsService $settings,
        private SampleDataService $samples,
        private CurrentStore $store,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        // Staff do not see sales numbers; their start page is Orders
        if ($request->user('admin')->cannot('reports')) {
            return redirect()->route('admin.orders.index');
        }

        return view('admin.dashboard.index', [
            'summary' => $this->dashboard->summary(),
            'onboarded' => $this->settings->isOnboarded($this->store->get()),
            'sampleCount' => $this->samples->count(),
        ]);
    }
}
