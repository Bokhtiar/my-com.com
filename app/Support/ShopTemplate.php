<?php

namespace App\Support;

use App\Enums\StoreTemplate;
use App\Tenancy\CurrentStore;
use Illuminate\View\View;

/**
 * Which template the current shop uses, and which Blade view a shop page uses.
 *
 * The owner (or staff) can preview another template: /?template=fashion keeps it for their
 * session until /?template=off. Customers always see the saved one.
 */
class ShopTemplate
{
    public const PREVIEW_KEY = 'template_preview';

    public function __construct(private CurrentStore $store) {}

    /** Worked out once per request (kept on the request, so a new request starts fresh) */
    public function current(): StoreTemplate
    {
        $attributes = request()->attributes;
        if (! $attributes->has('shop_template')) {
            $attributes->set('shop_template', $this->preview() ?? $this->saved());
        }

        return $attributes->get('shop_template');
    }

    public function saved(): StoreTemplate
    {
        return StoreTemplate::tryFrom((string) $this->store->get()?->setting('template')) ?? StoreTemplate::Market;
    }

    /** The template a store member is previewing, if any */
    public function preview(): ?StoreTemplate
    {
        if (! $this->canPreview()) {
            return null;
        }

        $request = request();
        if ($request->has('template')) {
            $chosen = StoreTemplate::tryFrom((string) $request->query('template'));
            $chosen ? session([self::PREVIEW_KEY => $chosen->value]) : session()->forget(self::PREVIEW_KEY);
        }

        $preview = StoreTemplate::tryFrom((string) session(self::PREVIEW_KEY));

        return $preview === $this->saved() ? null : $preview;
    }

    /** "home" → templates.fashion.home when the template has it, else customer.home */
    public function viewName(string $page): string
    {
        $own = "templates.{$this->current()->value}.{$page}";

        return view()->exists($own) ? $own : "customer.{$page}";
    }

    public function view(string $page, array $data = []): View
    {
        return view($this->viewName($page), $data);
    }

    /** Layout the shop pages extend */
    public function layout(): string
    {
        return $this->viewName('layouts.app');
    }

    private function canPreview(): bool
    {
        $store = $this->store->get();
        $user = auth('admin')->user();

        return $store !== null && $user !== null && $user->roleIn($store) !== null && request()->hasSession();
    }
}
