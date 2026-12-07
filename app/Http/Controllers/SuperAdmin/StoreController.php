<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\StoreActionRequest;
use App\Models\Store;
use App\Services\SuperAdmin\StoreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StoreController extends Controller
{
    public function __construct(private StoreService $stores) {}

    public function index(Request $request): View
    {
        return view('super-admin.stores.index', [
            'stores' => $this->stores->paginate($request->only('q', 'status')),
        ]);
    }

    public function show(Store $store): View
    {
        return view('super-admin.stores.show', ['store' => $store->load('owners', 'plan'), ...$this->stores->details($store)]);
    }

    public function suspend(StoreActionRequest $request, Store $store): RedirectResponse
    {
        $this->stores->suspend($store, $request->validated('reason'));

        return back()->with('success', "{$store->name} is suspended. Customers see a \"closed\" page.");
    }

    public function activate(Store $store): RedirectResponse
    {
        $this->stores->activate($store);

        return back()->with('success', "{$store->name} is open again.");
    }

    public function extendTrial(StoreActionRequest $request, Store $store): RedirectResponse
    {
        $this->stores->extendTrial($store, (int) $request->validated('days'));

        return back()->with('success', "Trial extended until {$store->trial_ends_at->format('d M Y')}.");
    }

    public function connectDomain(Store $store): RedirectResponse
    {
        $this->stores->markDomainConnected($store);

        return back()->with('success', "{$store->custom_domain} is connected to {$store->name}.");
    }

    public function loginAsOwner(Store $store): RedirectResponse
    {
        return redirect()->away($this->stores->loginAsOwner($store));
    }
}
