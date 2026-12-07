<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\CreateStoreRequest;
use App\Services\Platform\StoreProvisioningService;
use App\Services\Platform\StoreService;
use App\Services\StoreEntryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "My stores" on the main site: every store the user works in, and opening another one.
 */
class StoreController extends Controller
{
    public function __construct(
        private StoreService $stores,
        private StoreProvisioningService $provisioning,
        private StoreEntryService $entry,
    ) {}

    public function index(Request $request): View
    {
        return view('platform.stores.index', ['stores' => $this->stores->forUser($request->user('web'))]);
    }

    public function store(CreateStoreRequest $request): RedirectResponse
    {
        $user = $request->user('web');
        $store = $this->provisioning->create($user, $request->validated('store_name'), $request->validated('subdomain'));

        return redirect()->away($this->entry->link($user, $store, 'admin/welcome'));
    }

    /** One click into the store's admin panel (its own domain) */
    public function open(Request $request, int $store): RedirectResponse
    {
        $user = $request->user('web');

        return redirect()->away($this->entry->link($user, $this->stores->findForUser($user, $store)));
    }
}
