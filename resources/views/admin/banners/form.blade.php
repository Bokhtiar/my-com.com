@extends('admin.layouts.app')

@php $editing = $banner->exists; @endphp

@section('title', $editing ? 'Edit banner' : 'Add banner')
@section('heading', $editing ? 'Edit banner' : 'Add banner')

@section('content')
    <a href="{{ route('admin.banners.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm text-muted hover:text-primary-700">
        <x-icon name="chevron-left" class="size-4" /> Banners
    </a>

    <form method="POST" enctype="multipart/form-data"
        action="{{ $editing ? route('admin.banners.update', $banner) : route('admin.banners.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif

        <x-card class="max-w-3xl space-y-5">
            <x-image-input name="image" label="Banner image" :current="$banner->image" :required="! $editing" aspect="aspect-[8/3]"
                hint="Wide image, about 1600×600. JPG, PNG or WebP, up to 5 MB." />
            <div class="grid gap-5 sm:grid-cols-2">
                <x-input name="title" label="Title" :value="$banner->title" placeholder="e.g. Winter Collection" />
                <x-input name="subtitle" label="Subtitle" :value="$banner->subtitle" placeholder="e.g. Up to 40% off" />
                <x-input name="link" label="Link" :value="$banner->link" placeholder="/products?category=winter" hint="Where the banner goes when clicked." />
                <x-input name="button_text" label="Button text" :value="$banner->button_text" placeholder="Shop now" />
                <x-input name="sort_order" type="number" min="0" label="Display order" :value="$banner->sort_order ?? 0" />
            </div>
            <x-checkbox name="is_active" label="Show on store" :checked="$banner->is_active" />

            <div class="flex gap-3 border-t border-line/70 pt-5">
                <x-button type="submit">{{ $editing ? 'Save changes' : 'Create banner' }}</x-button>
                <x-button variant="ghost" href="{{ route('admin.banners.index') }}">Cancel</x-button>
            </div>
        </x-card>
    </form>
@endsection
