@if ($logs->isEmpty())
    <p class="px-5 py-8 text-center text-sm text-muted">Nothing yet.</p>
@else
    <ul class="divide-y divide-line/60 text-sm">
        @foreach ($logs as $log)
            <li class="flex flex-wrap items-baseline gap-x-3 gap-y-1 px-5 py-3">
                <span class="font-medium">{{ $log->label() }}</span>
                @if ($showStore && $log->store)
                    <a href="{{ route('super.stores.show', $log->store) }}" class="text-primary-700 hover:underline">{{ $log->store->name }}</a>
                @endif
                @if ($log->details)
                    <span class="text-xs text-muted">{{ collect($log->details)->map(fn ($v, $k) => "$k: $v")->implode(' · ') }}</span>
                @endif
                <span class="ml-auto text-xs text-muted">{{ $log->admin?->name ?? 'System' }} · {{ $log->created_at->format('d M, h:i A') }}</span>
            </li>
        @endforeach
    </ul>
@endif
