@props([
    'name',
    'label' => 'Image',
    'current' => null,   // stored path on the public disk
    'multiple' => false,
    'hint' => 'JPG, PNG or WebP, up to 4 MB.',
    'required' => false,
    'aspect' => 'aspect-square',
])

@php $errorKey = $multiple ? $name.'.*' : $name; @endphp

<div x-data="{
        previews: [],
        pick(e) { this.previews = [...e.target.files].map(f => URL.createObjectURL(f)); },
    }">
    <p class="mb-1.5 text-sm font-medium text-ink">{{ $label }} @if ($required)<span class="text-red-500">*</span>@endif</p>

    <div class="flex flex-wrap gap-3">
        @if ($current && ! $multiple)
            <img x-show="!previews.length" src="{{ Storage::url($current) }}" alt="" class="{{ $aspect }} h-28 rounded-xl border border-line object-cover">
        @endif
        <template x-for="src in previews" :key="src">
            <img :src="src" alt="" class="{{ $aspect }} h-28 rounded-xl border border-primary-300 object-cover">
        </template>

        <label class="{{ $aspect }} flex h-28 cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed border-line px-4 text-center text-xs text-muted transition hover:border-primary-300 hover:bg-primary-50 hover:text-primary-700">
            <x-icon name="image" class="size-6" />
            <span>{{ $multiple ? 'Add images' : ($current ? 'Change' : 'Upload') }}</span>
            <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only"
                name="{{ $multiple ? $name.'[]' : $name }}" @if ($multiple) multiple @endif
                @if ($required) required @endif x-on:change="pick($event)">
        </label>
    </div>

    @if ($hint)<p class="mt-1.5 text-xs text-muted">{{ $hint }}</p>@endif
    @error($name)<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    @if ($multiple)
        @foreach ($errors->get($errorKey) as $messages)
            @foreach ((array) $messages as $message)<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@endforeach
        @endforeach
    @endif
</div>
