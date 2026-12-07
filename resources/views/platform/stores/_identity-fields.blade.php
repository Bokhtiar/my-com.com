{{-- Business name + web address, with the address filled in from the name and checked live --}}
@php $suffix = '.'.config('lavirax.domain'); @endphp

<div x-data="{
        name: @js(old('store_name', '')),
        sub: @js(old('subdomain', '')),
        touched: @js(filled(old('subdomain'))),
        status: '', message: '', timer: null,
        slug(v) { return v.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 30).replace(/-+$/, ''); },
        fromName() { if (!this.touched) { this.sub = this.slug(this.name); this.check(); } },
        check() {
            clearTimeout(this.timer);
            if (this.sub.length < 3) { this.status = ''; return; }
            this.status = 'checking';
            this.timer = setTimeout(async () => {
                const res = await fetch(@js(route('platform.signup.check')) + '?subdomain=' + encodeURIComponent(this.sub), { headers: { Accept: 'application/json' } });
                const data = await res.json();
                this.status = res.ok ? 'ok' : 'taken';
                this.message = res.ok ? '' : (data.errors?.subdomain?.[0] ?? 'Not available');
            }, 350);
        },
    }" class="space-y-5">
    <x-input name="store_name" label="Shop name" x-model="name" x-on:input="fromName()" maxlength="60"
        placeholder="e.g. Rahim Fashion" hint="Shown on your shop. You can change it later." required />

    <div>
        <label for="subdomain" class="mb-1.5 block text-sm font-medium text-ink">Shop web address <span class="text-red-500">*</span></label>
        <div @class(['flex items-center overflow-hidden rounded-xl border bg-surface focus-within:ring-4 focus-within:ring-primary-100', 'border-red-400' => $errors->has('subdomain'), 'border-line focus-within:border-primary-400' => ! $errors->has('subdomain')])>
            <input type="text" name="subdomain" id="subdomain" x-model="sub" x-on:input="touched = true; sub = slug(sub) === sub ? sub : sub.toLowerCase(); check()"
                maxlength="30" autocomplete="off" required placeholder="rahim-fashion"
                class="min-w-0 flex-1 border-0 bg-transparent px-4 py-2.5 text-sm focus:ring-0 focus:outline-none">
            <span class="shrink-0 bg-canvas px-3 py-2.5 text-sm text-muted">{{ $suffix }}</span>
        </div>
        @error('subdomain')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @else
            <p class="mt-1 text-xs" x-cloak>
                <span x-show="status === 'checking'" class="text-muted">Checking…</span>
                <span x-show="status === 'ok'" class="text-emerald-700">✓ <span x-text="sub + @js($suffix)"></span> is free</span>
                <span x-show="status === 'taken'" class="text-red-600" x-text="message"></span>
                <span x-show="status === ''" class="text-muted">Small letters, numbers and dashes. Your own domain can be connected later.</span>
            </p>
        @enderror
    </div>
</div>
