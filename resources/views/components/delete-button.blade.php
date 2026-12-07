@props(['action', 'message' => 'Are you sure? This cannot be undone.', 'label' => null])

<form method="POST" action="{{ $action }}" x-data x-on:submit="if (!confirm(@js($message))) $event.preventDefault()" class="inline">
    @csrf
    @method('DELETE')
    <button type="submit" {{ $attributes->class('inline-flex items-center gap-1.5 rounded-lg p-2 text-sm font-medium text-muted transition hover:bg-red-50 hover:text-red-600') }}
        title="Delete">
        <x-icon name="trash" class="size-4" />
        @if ($label){{ $label }}@endif
    </button>
</form>
