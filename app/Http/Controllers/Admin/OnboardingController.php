<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StoreTheme;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OnboardingRequest;
use App\Services\Admin\SampleDataService;
use App\Services\Admin\StoreSettingsService;
use App\Tenancy\CurrentStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * First-time setup after signup: 1 look (description, logo, colours) → 2 contact & delivery → 3 ready.
 */
class OnboardingController extends Controller
{
    public function __construct(
        private StoreSettingsService $settings,
        private SampleDataService $samples,
        private CurrentStore $store,
    ) {}

    public function show(int $step = 1): View
    {
        $store = $this->store->get();

        return view('admin.onboarding.show', [
            'step' => min(max($step, 1), 3),
            'store' => $store,
            'theme' => $this->settings->theme($store),
            'themes' => StoreTheme::cases(),
            'sampleCount' => $this->samples->count(),
        ]);
    }

    public function update(OnboardingRequest $request, int $step): RedirectResponse
    {
        $store = $this->store->get();
        $this->settings->update($store, $request->validated());

        if ($step === 2) {
            $this->settings->markOnboarded($store);
        }

        return redirect()->route('admin.onboarding.show', $step + 1);
    }

    public function skip(): RedirectResponse
    {
        $this->settings->markOnboarded($this->store->get());

        return redirect()->route('admin.dashboard')->with('success', 'You can finish the setup any time from Settings.');
    }
}
