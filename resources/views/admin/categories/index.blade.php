@extends('admin.layouts.app')

@section('title', 'Categories')
@section('heading', 'Categories')

@section('content')
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" class="w-full sm:max-w-xs">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search categories..." class="form-control">
        </form>
        <x-button href="{{ route('admin.categories.create') }}"><x-icon name="plus" class="size-4" /> Add category</x-button>
    </div>

    <x-card padding="p-0" class="overflow-hidden">
        @if ($categories->isEmpty())
            <x-empty-state icon="grid" title="No categories yet" text="Categories group your products on the store, e.g. Men, Women, Electronics.">
                <x-button href="{{ route('admin.categories.create') }}">Add first category</x-button>
            </x-empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line/70 bg-canvas text-xs tracking-wide text-muted uppercase">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Category</th>
                            <th class="px-5 py-3 font-semibold">Products</th>
                            <th class="px-5 py-3 font-semibold">Order</th>
                            <th class="px-5 py-3 font-semibold">Status</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/60">
                        @foreach ($categories as $category)
                            <tr class="hover:bg-canvas/60">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        @if ($category->image)
                                            <img src="{{ Storage::url($category->image) }}" alt="" class="size-11 rounded-lg object-cover">
                                        @else
                                            <span class="flex size-11 items-center justify-center rounded-lg bg-primary-50 text-primary-600"><x-icon name="grid" /></span>
                                        @endif
                                        <span class="font-medium">{{ $category->name }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-muted">{{ $category->products_count }}</td>
                                <td class="px-5 py-3 text-muted">{{ $category->sort_order }}</td>
                                <td class="px-5 py-3">
                                    <x-badge :variant="$category->is_active ? 'success' : 'neutral'">{{ $category->is_active ? 'Active' : 'Hidden' }}</x-badge>
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.categories.edit', $category) }}" class="inline-flex rounded-lg p-2 text-muted hover:bg-primary-50 hover:text-primary-700" title="Edit">
                                        <x-icon name="edit" class="size-4" />
                                    </a>
                                    <x-delete-button :action="route('admin.categories.destroy', $category)" :message="'Delete category '.$category->name.'?'" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>

    <div class="mt-5">{{ $categories->links() }}</div>
@endsection
