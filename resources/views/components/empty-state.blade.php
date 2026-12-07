@props(['icon' => 'box', 'title', 'text' => null])

<div class="flex flex-col items-center px-6 py-16 text-center">
    <span class="flex size-14 items-center justify-center rounded-2xl bg-primary-50 text-primary-600">
        <x-icon :name="$icon" class="size-7" />
    </span>
    <p class="mt-4 font-semibold">{{ $title }}</p>
    @if ($text)<p class="mt-1 max-w-sm text-sm text-muted">{{ $text }}</p>@endif
    @if ($slot->isNotEmpty())<div class="mt-5">{{ $slot }}</div>@endif
</div>
