@extends('admin.layouts.app')

@section('title', 'Banners')
@section('heading', 'Banners')

@section('content')
    <div class="mb-5 flex items-center justify-between gap-3">
        <p class="text-sm text-muted">Banners rotate in the slider at the top of the store's home page.</p>
        <x-button href="{{ route('admin.banners.create') }}" class="shrink-0"><x-icon name="plus" class="size-4" /> Add banner</x-button>
    </div>

    @if ($banners->isEmpty())
        <x-card padding="p-0">
            <x-empty-state icon="image" title="No banners yet" text="Add a wide image (about 1600×600) to show at the top of the home page.">
                <x-button href="{{ route('admin.banners.create') }}">Add first banner</x-button>
            </x-empty-state>
        </x-card>
    @else
        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($banners as $banner)
                <x-card padding="p-0" class="overflow-hidden">
                    <div class="relative aspect-[8/3] bg-primary-50">
                        <img src="{{ Storage::url($banner->image) }}" alt="" class="size-full object-cover">
                        <x-badge :variant="$banner->is_active ? 'success' : 'neutral'" class="absolute top-3 left-3">
                            {{ $banner->is_active ? 'Active' : 'Hidden' }}
                        </x-badge>
                    </div>
                    <div class="flex items-start justify-between gap-3 p-4">
                        <div class="min-w-0">
                            <p class="truncate font-semibold">{{ $banner->title ?: 'Untitled banner' }}</p>
                            <p class="truncate text-xs text-muted">Order {{ $banner->sort_order }} @if ($banner->link) · {{ $banner->link }} @endif</p>
                        </div>
                        <div class="flex shrink-0">
                            <a href="{{ route('admin.banners.edit', $banner) }}" class="rounded-lg p-2 text-muted hover:bg-primary-50 hover:text-primary-700" title="Edit">
                                <x-icon name="edit" class="size-4" />
                            </a>
                            <x-delete-button :action="route('admin.banners.destroy', $banner)" message="Delete this banner?" />
                        </div>
                    </div>
                </x-card>
            @endforeach
        </div>
    @endif
@endsection
