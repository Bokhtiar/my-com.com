@extends($shopLayout)

@php $symbol = config('shop.currency_symbol'); @endphp

@section('title', 'My account')

@section('content')
    <div class="container-page py-8 md:py-12">
        <div class="flex flex-wrap items-center gap-3">
            <div class="flex-1">
                <h1 class="text-2xl md:text-4xl">Hi, {{ Str::before($customer->name, ' ') }}</h1>
                <p class="mt-1 text-sm text-muted">{{ $customer->phone }}</p>
            </div>
            <x-button href="{{ route('wishlist.index') }}" variant="outline" size="sm"><x-icon name="heart" class="size-4" /> My wishlist</x-button>
            <form method="POST" action="{{ route('account.logout') }}">
                @csrf
                <x-button type="submit" variant="outline" size="sm"><x-icon name="logout" class="size-4" /> Log out</x-button>
            </form>
        </div>

        <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_22rem]">
            {{-- Orders --}}
            <section>
                <h2 class="mb-3 text-lg">My orders</h2>
                @if ($orders->isEmpty())
                    <x-card class="text-center">
                        <p class="text-muted">No orders yet.</p>
                        <x-button href="{{ route('products.index') }}" class="mt-4">Start shopping</x-button>
                    </x-card>
                @else
                    <x-card padding="p-0" class="overflow-hidden">
                        <ul class="divide-y divide-line/60">
                            @foreach ($orders as $order)
                                <li>
                                    <a href="{{ route('account.orders.show', $order) }}" class="flex flex-wrap items-center gap-3 px-5 py-4 hover:bg-canvas">
                                        <div class="min-w-0 flex-1">
                                            <p class="font-semibold">{{ $order->order_number }}</p>
                                            <p class="text-xs text-muted">{{ $order->created_at->format('d M Y') }} · {{ $order->items_count }} {{ Str::plural('item', $order->items_count) }}</p>
                                        </div>
                                        <span class="font-semibold">{{ $symbol }}{{ number_format($order->total) }}</span>
                                        <x-badge :variant="$order->status->color()">{{ $order->status->label() }}</x-badge>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </x-card>
                    <div class="mt-4">{{ $orders->links() }}</div>
                @endif
            </section>

            {{-- Details --}}
            <x-card class="self-start">
                <h2 class="text-lg">My details</h2>
                <form method="POST" action="{{ route('account.update') }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')
                    <x-input name="name" label="Full name" :value="$customer->name" required />
                    <x-input name="email" type="email" label="Email (optional)" :value="$customer->email" />
                    <details class="rounded-xl bg-canvas p-3 text-sm" @if ($errors->hasAny(['current_password', 'password'])) open @endif>
                        <summary class="cursor-pointer font-medium">Change password</summary>
                        <div class="mt-3 space-y-3">
                            <x-input name="current_password" type="password" label="Current password" autocomplete="current-password" />
                            <x-input name="password" type="password" label="New password" autocomplete="new-password" />
                            <x-input name="password_confirmation" type="password" label="New password again" autocomplete="new-password" />
                        </div>
                    </details>
                    <x-button type="submit" class="w-full">Save</x-button>
                </form>
            </x-card>
        </div>
    </div>
@endsection
