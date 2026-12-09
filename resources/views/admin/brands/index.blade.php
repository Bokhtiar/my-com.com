@extends('admin.layouts.app')

@section('title', 'Brands')
@section('heading', 'Brands')

@section('content')
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" class="w-full sm:max-w-xs">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search brands..." class="form-control">
        </form>
        <x-button href="{{ route('admin.brands.create') }}"><x-icon name="plus" class="size-4" /> Add brand</x-button>
    </div>

    <x-card padding="p-0" class="overflow-hidden">
        @if ($brands->isEmpty())
            <x-empty-state icon="grid" title="No brands yet" text="Brands are optional. Pick one on a product and shoppers can filter by it.">
                <x-button href="{{ route('admin.brands.create') }}">Add first brand</x-button>
            </x-empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line/70 bg-canvas text-xs tracking-wide text-muted uppercase">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Brand</th>
                            <th class="px-5 py-3 font-semibold">Products</th>
                                                        <th class="px-5 py-3 font-semibold">Status</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/60">
                        @foreach ($brands as $brand)
                            <tr class="hover:bg-canvas/60">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        @if ($brand->logo)
                                            <img src="{{ Storage::url($brand->logo) }}" alt="" class="size-11 rounded-lg object-contain bg-white border border-line/60">
                                        @else
                                            <span class="flex size-11 items-center justify-center rounded-lg bg-primary-50 text-primary-600"><x-icon name="award" /></span>
                                        @endif
                                        <span class="font-medium">{{ $brand->name }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-muted">{{ $brand->products_count }}</td>
                                <td class="px-5 py-3">
                                    <x-badge :variant="$brand->is_active ? 'success' : 'neutral'">{{ $brand->is_active ? 'Active' : 'Hidden' }}</x-badge>
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.brands.edit', $brand) }}" class="inline-flex rounded-lg p-2 text-muted hover:bg-primary-50 hover:text-primary-700" title="Edit">
                                        <x-icon name="edit" class="size-4" />
                                    </a>
                                    <x-delete-button :action="route('admin.brands.destroy', $brand)" :message="'Delete brand '.$brand->name.'?'" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>

    <div class="mt-5">{{ $brands->links() }}</div>
@endsection
