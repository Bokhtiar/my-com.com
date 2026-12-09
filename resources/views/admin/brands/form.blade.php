@extends('admin.layouts.app')

@php $editing = $brand->exists; @endphp

@section('title', $editing ? 'Edit brand' : 'Add brand')
@section('heading', $editing ? 'Edit brand' : 'Add brand')

@section('content')
    <a href="{{ route('admin.brands.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm text-muted hover:text-primary-700">
        <x-icon name="chevron-left" class="size-4" /> Brands
    </a>

    <form method="POST" enctype="multipart/form-data"
        action="{{ $editing ? route('admin.brands.update', $brand) : route('admin.brands.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif

        <x-card class="max-w-2xl space-y-5">
            <x-input name="name" label="Name" :value="$brand->name" placeholder="e.g. Walton" required />
            <x-image-input name="logo" label="Logo" :current="$brand->logo" />
            @if ($editing && $brand->logo)
                <x-checkbox name="remove_logo" label="Remove current logo" />
            @endif
            <x-checkbox name="is_active" label="Show on store" :checked="$brand->is_active" />

            <div class="flex gap-3 border-t border-line/70 pt-5">
                <x-button type="submit">{{ $editing ? 'Save changes' : 'Create brand' }}</x-button>
                <x-button variant="ghost" href="{{ route('admin.brands.index') }}">Cancel</x-button>
            </div>
        </x-card>
    </form>
@endsection
