@props(['name', 'label', 'checked' => false, 'hint' => null])

{{-- Hidden 0 so an unticked box still sends a value --}}
<label class="flex cursor-pointer items-start gap-3">
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $checked))
        {{ $attributes->class('mt-0.5 size-5 rounded-md border-line text-primary-600 accent-primary-600 focus:ring-primary-200') }}>
    <span>
        <span class="block text-sm font-medium text-ink">{{ $label }}</span>
        @if ($hint)<span class="block text-xs text-muted">{{ $hint }}</span>@endif
    </span>
</label>
