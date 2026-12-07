@extends('admin.layouts.app')

@php $editing = $category->exists; @endphp

@section('title', $editing ? 'Edit category' : 'Add category')
@section('heading', $editing ? 'Edit category' : 'Add category')

@section('content')
    <a href="{{ route('admin.categories.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm text-muted hover:text-primary-700">
        <x-icon name="chevron-left" class="size-4" /> Categories
    </a>

    <form method="POST" enctype="multipart/form-data"
        action="{{ $editing ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif

        <x-card class="max-w-2xl space-y-5">
            <x-input name="name" label="Name" :value="$category->name" placeholder="e.g. Women's Fashion" required />
            <x-input name="sort_order" type="number" min="0" label="Display order" :value="$category->sort_order ?? 0"
                hint="Lower number shows first on the store." />
            <x-image-input name="image" label="Image" :current="$category->image" />
            @if ($editing && $category->image)
                <x-checkbox name="remove_image" label="Remove current image" />
            @endif
            <x-checkbox name="is_active" label="Show on store" :checked="$category->is_active" />

            <div class="flex gap-3 border-t border-line/70 pt-5">
                <x-button type="submit">{{ $editing ? 'Save changes' : 'Create category' }}</x-button>
                <x-button variant="ghost" href="{{ route('admin.categories.index') }}">Cancel</x-button>
            </div>
        </x-card>
    </form>
@endsection
