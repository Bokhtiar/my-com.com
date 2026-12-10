<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StoreTemplate;
use App\Enums\StoreTheme;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSettingsRequest;
use App\Services\Admin\DomainService;
use App\Services\Admin\StoreSettingsService;
use App\Support\ShopTemplate;
use App\Tenancy\CurrentStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StoreSettingsController extends Controller
{
    public function __construct(private StoreSettingsService $settings, private CurrentStore $store, private DomainService $domains, private ShopTemplate $templates) {}

    public function edit(): View
    {
        $store = $this->store->get();

        return view('admin.settings.edit', [
            'store' => $store,
            'theme' => $this->settings->theme($store),
            'themes' => StoreTheme::cases(),
            'template' => $this->templates->saved(),
            'templates' => StoreTemplate::cases(),
            'domain' => $this->domains->details(),
        ]);
    }

    public function update(StoreSettingsRequest $request): RedirectResponse
    {
        $this->settings->update($this->store->get(), $request->validated());

        return redirect()->route('admin.settings.edit')->with('success', 'Store settings saved.');
    }
}
