@extends('admin.layouts.app')

@section('title', 'Store settings')
@section('heading', 'Store settings')

@section('content')
    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="max-w-3xl space-y-6">
        @csrf
        @method('PUT')

        {{-- Shop --}}
        <x-card class="space-y-5">
            <div>
                <p class="font-semibold">Shop</p>
                <p class="mt-1 text-sm text-muted">
                    Your shop address:
                    <a href="{{ $store->url() }}" target="_blank" class="font-medium text-primary-700 hover:underline">{{ Str::after(rtrim($store->url(), '/'), '://') }}</a>
                </p>
            </div>
            <x-input name="name" label="Shop name" :value="$store->name" maxlength="60" hint="Shown in the header, invoices and emails. Must be unique." required />
            <x-input name="tagline" label="Short description" :value="$store->setting('tagline')" maxlength="160"
                :placeholder="config('shop.tagline')" hint="One line about your shop, shown in the footer and on Google." />
            <x-image-input name="logo" label="Logo" :current="$store->setting('logo')" hint="Square PNG, JPG or WebP, up to 2 MB." />
            @if ($store->setting('logo'))
                <x-checkbox name="remove_logo" label="Remove logo (show the first letter instead)" />
            @endif
        </x-card>

        {{-- Shop design --}}
        <x-card id="template" class="scroll-mt-24">
            <p class="font-semibold">Shop design</p>
            <p class="mt-1 text-sm text-muted">How your shop looks. Products, orders and settings stay the same when you switch.</p>
            <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($templates as $option)
                    <label class="cursor-pointer">
                        <input type="radio" name="template" value="{{ $option->value }}" class="peer sr-only" @checked(old('template', $template->value) === $option->value)>
                        <span class="flex h-full flex-col rounded-xl border-2 border-line bg-surface p-4 transition peer-checked:border-ink peer-focus-visible:ring-4 peer-focus-visible:ring-primary-200 hover:border-primary-300">
                            <span class="flex items-center justify-between gap-2">
                                <span class="font-semibold">{{ $option->label() }}</span>
                                @if ($option === $template)<x-badge variant="success">In use</x-badge>@endif
                            </span>
                            <span class="mt-1 flex-1 text-sm text-muted">{{ $option->description() }}</span>
                            <a href="{{ url('/') }}?template={{ $option->value }}" target="_blank" rel="noopener"
                                class="mt-3 inline-flex items-center gap-1 text-sm font-semibold text-primary-700 hover:underline">
                                Preview <x-icon name="chevron-right" class="size-4" />
                            </a>
                        </span>
                    </label>
                @endforeach
            </div>
            @error('template')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
        </x-card>

        {{-- Colours --}}
        <x-card>
            <p class="font-semibold">Colours</p>
            <p class="mt-1 text-sm text-muted">Buttons, links and highlights on your shop.</p>
            <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach ($themes as $option)
                    <label class="cursor-pointer">
                        <input type="radio" name="theme" value="{{ $option->value }}" class="peer sr-only" @checked(old('theme', $theme->value) === $option->value)>
                        <span class="flex items-center gap-3 rounded-xl border-2 border-line bg-surface p-3 transition peer-checked:border-ink peer-focus-visible:ring-4 peer-focus-visible:ring-primary-200 hover:border-primary-300">
                            <span class="flex -space-x-1.5">
                                <span class="size-7 rounded-full ring-2 ring-white" style="background: {{ $option->swatch() }}"></span>
                                <span class="size-7 rounded-full ring-2 ring-white" style="background: {{ $option->primary()[1] }}"></span>
                                <span class="size-7 rounded-full ring-2 ring-white" style="background: {{ $option->accent()[5] }}"></span>
                            </span>
                            <span class="text-sm font-semibold">{{ $option->label() }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
            @error('theme')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
        </x-card>

        {{-- Contact --}}
        <x-card class="space-y-5">
            <div>
                <p class="font-semibold">Contact</p>
                <p class="mt-1 text-sm text-muted">Shown in the footer, on the home page and on invoices.</p>
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-input name="phone" label="Phone" :value="$store->setting('phone')" placeholder="01XXXXXXXXX" />
                <x-input name="email" type="email" label="Email" :value="$store->setting('email')" placeholder="support@yourshop.com" />
            </div>
            <x-input name="address" label="Address" :value="$store->setting('address')" placeholder="Area, City" />
        </x-card>

        {{-- Delivery --}}
        <x-card class="space-y-5">
            <div>
                <p class="font-semibold">Delivery charge</p>
                <p class="mt-1 text-sm text-muted">Added to every order at checkout. Use 0 for free delivery.</p>
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-input name="delivery_inside_dhaka" type="number" min="0" max="5000" label="Inside Dhaka ({{ config('shop.currency_symbol') }})"
                    :value="$store->setting('delivery_inside_dhaka', config('shop.delivery_charge.inside_dhaka'))" required />
                <x-input name="delivery_outside_dhaka" type="number" min="0" max="5000" label="Outside Dhaka ({{ config('shop.currency_symbol') }})"
                    :value="$store->setting('delivery_outside_dhaka', config('shop.delivery_charge.outside_dhaka'))" required />
            </div>
        </x-card>

        {{-- Social --}}
        <x-card class="space-y-5">
            <div>
                <p class="font-semibold">Social links</p>
                <p class="mt-1 text-sm text-muted">Leave empty to hide the link.</p>
            </div>
            <x-input name="facebook" type="url" label="Facebook page" :value="$store->setting('facebook')" placeholder="https://facebook.com/yourshop" />
            <x-input name="instagram" type="url" label="Instagram" :value="$store->setting('instagram')" placeholder="https://instagram.com/yourshop" />
            <x-input name="youtube" type="url" label="YouTube" :value="$store->setting('youtube')" placeholder="https://youtube.com/@yourshop" />
        </x-card>

        {{-- Flash sale --}}
        @php $flashEnds = app(\App\Services\Admin\StoreSettingsService::class)->flashSaleEndsAt($store); @endphp
        <x-card class="space-y-5">
            <div>
                <p class="font-semibold">Flash Sale countdown</p>
                <p class="mt-1 text-sm text-muted">
                    Products tagged "Flash Sale" show on the home page with a timer counting down to this time.
                    After it ends the section hides by itself. Leave empty for no timer.
                </p>
            </div>
            <x-input name="flash_sale_ends_at" type="datetime-local" label="Sale ends at"
                :value="$flashEnds?->timezone(config('app.timezone'))->format('Y-m-d\TH:i')" />
            @if ($flashEnds?->isPast())
                <p class="-mt-3 text-xs font-medium text-amber-700">This sale ended {{ $flashEnds->diffForHumans() }}; the Flash Sale section is hidden.</p>
            @endif
        </x-card>

        <div class="sticky bottom-0 -mx-4 border-t border-line/70 bg-canvas/95 px-4 py-4 backdrop-blur sm:mx-0 sm:rounded-card sm:border sm:px-6">
            <x-button type="submit">Save settings</x-button>
        </div>
    </form>

    {{-- Own domain (separate forms, outside the settings form) --}}
    <x-card id="domain" class="mt-6 max-w-3xl scroll-mt-24 space-y-5">
        <div class="flex flex-wrap items-start gap-2">
            <div class="flex-1">
                <p class="font-semibold">Own domain</p>
                <p class="mt-1 text-sm text-muted">Open your shop on a domain you bought, like <span class="font-medium">yourshop.com</span>.</p>
            </div>
            @if ($store->hasDomain())
                <x-badge variant="success">Connected</x-badge>
            @elseif ($store->custom_domain)
                <x-badge variant="warning">Waiting for DNS</x-badge>
            @endif
        </div>

        @if (! $domain['allowed'])
            <div class="rounded-xl bg-canvas p-4 text-sm">
                Your {{ $store->plan?->name }} plan does not include an own domain.
                <a href="{{ route('admin.billing.index') }}" class="font-medium text-primary-700 hover:underline">See plans</a>
            </div>
        @elseif ($store->hasDomain())
            <p class="text-sm">
                <a href="{{ $store->url() }}" target="_blank" class="font-medium text-primary-700 hover:underline">{{ $store->custom_domain }}</a>
                opens your shop. Visitors to {{ $store->subdomainHost() }} are sent there.
            </p>
            <x-delete-button :action="route('admin.domain.destroy')" label="Remove domain" message="Remove this domain? Your shop goes back to its {{ config('lavirax.name') }} address." />
        @elseif ($store->custom_domain)
            <div class="space-y-3 text-sm">
                <p>Add these records where you bought <span class="font-medium">{{ $store->custom_domain }}</span> (DNS settings), then press <strong>Check now</strong>.</p>
                <div class="overflow-x-auto rounded-xl border border-line/70">
                    <table class="w-full text-left">
                        <thead class="bg-canvas text-xs text-muted uppercase"><tr><th class="px-4 py-2">Type</th><th class="px-4 py-2">Name</th><th class="px-4 py-2">Value</th></tr></thead>
                        <tbody class="divide-y divide-line/60 font-mono text-xs">
                            <tr><td class="px-4 py-2.5">TXT</td><td class="px-4 py-2.5">{{ $domain['recordName'] }}</td><td class="px-4 py-2.5 break-all">{{ $domain['recordValue'] }}</td></tr>
                            <tr><td class="px-4 py-2.5">CNAME</td><td class="px-4 py-2.5">www.{{ $store->custom_domain }}</td><td class="px-4 py-2.5">{{ $domain['target'] }}</td></tr>
                            @if ($domain['serverIp'])
                                <tr><td class="px-4 py-2.5">A</td><td class="px-4 py-2.5">{{ $store->custom_domain }}</td><td class="px-4 py-2.5">{{ $domain['serverIp'] }}</td></tr>
                            @endif
                        </tbody>
                    </table>
                </div>
                <p class="text-xs text-muted">
                    DNS changes can take a few hours. We check every 10 minutes and tell you when it works.
                    @if ($store->domain_checked_at) Last checked {{ $store->domain_checked_at->diffForHumans() }}. @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form method="POST" action="{{ route('admin.domain.check') }}">
                    @csrf
                    <x-button type="submit" size="sm">Check now</x-button>
                </form>
                <x-delete-button :action="route('admin.domain.destroy')" label="Remove" message="Remove this domain?" />
            </div>
        @endif

        @if ($domain['allowed'] && ! $store->hasDomain())
            <form method="POST" action="{{ route('admin.domain.store') }}" class="flex flex-col gap-2 sm:flex-row sm:items-start">
                @csrf
                <div class="flex-1">
                    <x-input name="domain" :value="$store->custom_domain" placeholder="yourshop.com" aria-label="Domain" />
                </div>
                <x-button type="submit" :variant="$store->custom_domain ? 'outline' : 'primary'">{{ $store->custom_domain ? 'Change' : 'Add domain' }}</x-button>
            </form>
        @endif
    </x-card>
@endsection
