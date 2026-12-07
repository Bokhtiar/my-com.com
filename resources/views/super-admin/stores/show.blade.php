@extends('super-admin.layouts.app')

@php use App\Enums\StoreStatus; @endphp

@section('title', $store->name)
@section('heading', $store->name)

@section('content')
    <a href="{{ route('super.stores.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm text-muted hover:text-primary-700">
        <x-icon name="chevron-left" class="size-4" /> Stores
    </a>

    <div class="grid gap-6 xl:grid-cols-[1fr_22rem]">
        <div class="space-y-6">
            <x-card>
                <div class="flex flex-wrap items-start gap-4">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-xl">{{ $store->name }}</h2>
                            <x-badge :variant="$store->status->color()">{{ $store->status->label() }}</x-badge>
                        </div>
                        <a href="{{ $store->url() }}" target="_blank" class="text-sm text-primary-700 hover:underline">{{ Str::after(rtrim($store->url(), '/'), '://') }}</a>
                    </div>
                    <form method="POST" action="{{ route('super.stores.login-as-owner', $store) }}" target="_blank">
                        @csrf
                        <x-button type="submit" variant="outline" size="sm"><x-icon name="user" class="size-4" /> Log in as owner</x-button>
                    </form>
                </div>

                <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-4">
                    <div><dt class="text-muted">Products</dt><dd class="text-lg font-semibold">{{ number_format($productCount) }}</dd></div>
                    <div><dt class="text-muted">Orders</dt><dd class="text-lg font-semibold">{{ number_format($orderCount) }}</dd></div>
                    <div><dt class="text-muted">Sales · 30 days</dt><dd class="text-lg font-semibold">{{ config('shop.currency_symbol') }}{{ number_format($sales30) }}</dd></div>
                    <div><dt class="text-muted">Last order</dt><dd class="text-lg font-semibold">{{ $lastOrderAt ? \Carbon\Carbon::parse($lastOrderAt)->diffForHumans() : '—' }}</dd></div>
                </dl>

                <dl class="mt-6 grid gap-3 border-t border-line/70 pt-5 text-sm sm:grid-cols-2">
                    <div><dt class="text-muted">Created</dt><dd>{{ $store->created_at->format('d M Y, h:i A') }}</dd></div>
                    <div><dt class="text-muted">Trial ends</dt><dd>{{ $store->trial_ends_at?->format('d M Y') ?? '—' }}</dd></div>
                    <div><dt class="text-muted">Plan</dt><dd>{{ $store->plan?->name ?? '—' }} @if ($store->plan_ends_at)<span class="text-xs text-muted">(paid until {{ $store->plan_ends_at->format('d M Y') }})</span>@endif</dd></div>
                    <div><dt class="text-muted">Invoices</dt><dd><a href="{{ route('super.invoices.index') }}" class="text-primary-700 hover:underline">{{ $invoiceCount }} total</a></dd></div>
                    <div><dt class="text-muted">Custom domain</dt><dd>{{ $store->custom_domain ?? '—' }} @if ($store->custom_domain)<span class="text-xs text-muted">({{ $store->domain_verified_at ? 'connected' : 'not connected' }})</span>@endif</dd></div>
                    <div><dt class="text-muted">Phone</dt><dd>{{ $store->setting('phone') ?? '—' }}</dd></div>
                </dl>
            </x-card>

            <x-card padding="p-0" class="overflow-hidden">
                <p class="border-b border-line/70 px-5 py-4 font-semibold">Team</p>
                <ul class="divide-y divide-line/60">
                    @foreach ($members as $member)
                        @php $role = \App\Enums\StoreRole::from($member->pivot->role); @endphp
                        <li class="flex items-center gap-3 px-5 py-3">
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium">{{ $member->name }}</p>
                                <p class="truncate text-xs text-muted">{{ $member->email }}</p>
                            </div>
                            <x-badge :variant="$role->color()">{{ $role->label() }}</x-badge>
                        </li>
                    @endforeach
                </ul>
            </x-card>

            <x-card padding="p-0" class="overflow-hidden">
                <p class="border-b border-line/70 px-5 py-4 font-semibold">Activity</p>
                @include('super-admin.audit._list', ['logs' => $logs, 'showStore' => false])
            </x-card>
        </div>

        {{-- Actions --}}
        <div class="space-y-6">
            <x-card class="space-y-4">
                <p class="font-semibold">Trial</p>
                <form method="POST" action="{{ route('super.stores.extend-trial', $store) }}" class="flex gap-2">
                    @csrf
                    <input type="number" name="days" min="1" max="365" value="7" class="form-control w-24" aria-label="Days">
                    <x-button type="submit" variant="secondary" class="flex-1">Extend trial</x-button>
                </form>
                @error('days')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                <p class="text-xs text-muted">Adds days from the trial end (or from today if it already ended) and opens the store.</p>
            </x-card>

            @if ($store->custom_domain && ! $store->domain_verified_at)
                <x-card class="space-y-3">
                    <p class="font-semibold">Own domain</p>
                    <p class="text-sm text-muted"><span class="font-medium text-ink">{{ $store->custom_domain }}</span> is waiting for DNS
                        (last checked {{ $store->domain_checked_at?->diffForHumans() ?? 'never' }}).</p>
                    <form method="POST" action="{{ route('super.stores.connect-domain', $store) }}">
                        @csrf
                        <x-button type="submit" variant="secondary" class="w-full">Mark connected</x-button>
                    </form>
                    <p class="text-xs text-muted">Skips the DNS check. Use it locally (with an /etc/hosts entry) or when you know the domain points here.</p>
                </x-card>
            @endif

            <x-card class="space-y-4">
                <p class="font-semibold">Store status</p>
                @if ($store->status === StoreStatus::Suspended)
                    <p class="text-sm text-muted">Customers see a "closed" page. The owner can still open the admin panel.</p>
                    <form method="POST" action="{{ route('super.stores.activate', $store) }}">
                        @csrf
                        <x-button type="submit" class="w-full">Activate store</x-button>
                    </form>
                @else
                    <form method="POST" action="{{ route('super.stores.suspend', $store) }}" class="space-y-3" x-data
                        x-on:submit="if (!confirm('Suspend {{ addslashes($store->name) }}? Customers will not be able to order.')) $event.preventDefault()">
                        @csrf
                        <x-input name="reason" label="Reason (only for the log)" placeholder="e.g. unpaid, fraud report" />
                        <x-button type="submit" variant="danger" class="w-full">Suspend store</x-button>
                    </form>
                @endif
            </x-card>
        </div>
    </div>
@endsection
