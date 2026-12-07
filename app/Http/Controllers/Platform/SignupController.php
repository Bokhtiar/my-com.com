<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\CheckSubdomainRequest;
use App\Http\Requests\Platform\SignupRequest;
use App\Services\Platform\SignupService;
use App\Services\StoreEntryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SignupController extends Controller
{
    public function __construct(private SignupService $signup, private StoreEntryService $entry) {}

    public function create(): View
    {
        return view('platform.auth.signup');
    }

    /** Account + store, then straight into the new store's setup wizard */
    public function store(SignupRequest $request): RedirectResponse
    {
        $store = $this->signup->register($request->validated());

        return redirect()->away($this->entry->link($request->user('web'), $store, 'admin/welcome'));
    }

    public function check(CheckSubdomainRequest $request): JsonResponse
    {
        return response()->json(['available' => true, 'subdomain' => $request->validated('subdomain')]);
    }
}
