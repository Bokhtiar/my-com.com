@extends('super-admin.layouts.app')

@section('title', 'Stores')
@section('heading', 'Stores')

@section('content')
    <form method="GET" class="mb-5 flex flex-col gap-3 sm:flex-row">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Name, address or owner email…" class="form-control sm:max-w-xs">
        <select name="status" onchange="this.form.submit()" class="form-control pr-10 sm:max-w-48" aria-label="Status">
            <option value="">All statuses</option>
            @foreach (\App\Enums\StoreStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
    </form>

    <x-card padding="p-0" class="overflow-hidden">
        @if ($stores->isEmpty())
            <x-empty-state icon="home" title="No stores found" text="Try another search or status." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line/70 bg-canvas text-xs tracking-wide text-muted uppercase">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Store</th>
                            <th class="px-5 py-3 font-semibold">Owner</th>
                            <th class="px-5 py-3 font-semibold">Status</th>
                            <th class="px-5 py-3 font-semibold">Products</th>
                            <th class="px-5 py-3 font-semibold">Orders</th>
                            <th class="px-5 py-3 font-semibold">Team</th>
                            <th class="px-5 py-3 font-semibold">Created</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/60">
                        @foreach ($stores as $store)
                            <tr class="hover:bg-canvas/60">
                                <td class="px-5 py-3">
                                    <a href="{{ route('super.stores.show', $store) }}" class="font-medium hover:text-primary-700">{{ $store->name }}</a>
                                    <p class="text-xs text-muted">{{ $store->custom_domain && $store->domain_verified_at ? $store->custom_domain : $store->subdomain.'.'.config('lavirax.domain') }}</p>
                                </td>
                                <td class="px-5 py-3 text-muted">{{ $store->owners->first()?->email ?? '—' }}</td>
                                <td class="px-5 py-3">
                                    <x-badge :variant="$store->status->color()">{{ $store->status->label() }}</x-badge>
                                    @if ($store->status === \App\Enums\StoreStatus::Trial && $store->trial_ends_at)
                                        <p class="mt-1 text-xs text-muted">until {{ $store->trial_ends_at->format('d M') }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-muted">{{ $store->products_count }}</td>
                                <td class="px-5 py-3 text-muted">{{ $store->orders_count }}</td>
                                <td class="px-5 py-3 text-muted">{{ $store->users_count }}</td>
                                <td class="px-5 py-3 whitespace-nowrap text-muted">{{ $store->created_at->format('d M Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>

    <div class="mt-5">{{ $stores->links() }}</div>
@endsection
