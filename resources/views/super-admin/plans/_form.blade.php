{{-- Fields for one plan; $plan is null for a new plan --}}
<div class="grid gap-4 sm:grid-cols-2">
    <x-input name="name" label="Name" :value="$plan?->name" maxlength="50" :id="'name-'.($plan?->id ?? 'new')" required />
    <x-input name="price_monthly" type="number" step="1" min="0" label="Price per month (৳)" :value="$plan ? (int) $plan->price_monthly : null" :id="'price-'.($plan?->id ?? 'new')" required />
    <x-input name="max_products" type="number" min="1" label="Max products" :value="$plan?->max_products" hint="Empty = unlimited" :id="'products-'.($plan?->id ?? 'new')" />
    <x-input name="max_staff" type="number" min="0" label="Max team members" :value="$plan?->max_staff" hint="Besides the owner. Empty = unlimited" :id="'staff-'.($plan?->id ?? 'new')" />
    <div class="sm:col-span-2">
        <x-input name="description" label="Short description" :value="$plan?->description" maxlength="160" :id="'desc-'.($plan?->id ?? 'new')" />
    </div>
    <x-input name="sort_order" type="number" min="0" label="Order on the page" :value="$plan?->sort_order ?? 0" :id="'sort-'.($plan?->id ?? 'new')" />
    <div class="flex flex-col justify-end gap-2 text-sm">
        <label class="flex items-center gap-2"><input type="checkbox" name="custom_domain" value="1" class="rounded" @checked($plan?->custom_domain)> Own domain allowed</label>
        <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" class="rounded" @checked($plan?->is_active ?? true)> Shown to stores</label>
    </div>
</div>
