{{-- Shown only to a store member who is previewing a template that isn't saved yet --}}
@php $previewing = app(\App\Support\ShopTemplate::class)->preview(); @endphp
@if ($previewing)
    <div class="relative z-50 bg-accent-500 px-4 py-2 text-center text-sm text-white">
        Previewing the <strong>{{ $previewing->label() }}</strong> template — customers still see your saved one.
        <a href="{{ route('admin.settings.edit') }}#template" class="ml-2 font-semibold underline">Use it</a>
        <a href="{{ url()->current() }}?template=off" class="ml-3 underline opacity-90">Exit preview</a>
    </div>
@endif
