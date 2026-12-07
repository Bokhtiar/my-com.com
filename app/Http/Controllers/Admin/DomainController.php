<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ConnectDomainRequest;
use App\Services\Admin\DomainService;
use Illuminate\Http\RedirectResponse;

class DomainController extends Controller
{
    public function __construct(private DomainService $domains) {}

    public function store(ConnectDomainRequest $request): RedirectResponse
    {
        $this->domains->connect($request->validated('domain'));

        return $this->back()->with('success', 'Domain saved. Add the DNS records below, then press "Check now".');
    }

    public function check(): RedirectResponse
    {
        return $this->domains->check()
            ? $this->back()->with('success', 'Your domain is connected.')
            : $this->back()->with('error', 'We cannot see the DNS records yet. DNS changes can take a few hours; we keep checking every 10 minutes.');
    }

    public function destroy(): RedirectResponse
    {
        $this->domains->remove();

        return $this->back()->with('success', 'Domain removed. Your shop uses its '.config('lavirax.name').' address again.');
    }

    private function back(): RedirectResponse
    {
        return redirect()->to(route('admin.settings.edit').'#domain');
    }
}
