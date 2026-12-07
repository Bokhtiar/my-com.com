{{-- The store's colour theme: overrides the primary/accent colour variables from app.css --}}
@if ($currentStore)
    @php $theme = app(\App\Services\Admin\StoreSettingsService::class)->theme($currentStore); @endphp
    @if ($theme !== \App\Enums\StoreTheme::Sage)
        <style>:root{ {{ $theme->cssVariables() }} }</style>
    @endif
@endif
