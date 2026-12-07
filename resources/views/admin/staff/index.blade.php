@extends('admin.layouts.app')

@php
    $me = auth('admin')->user();
    $roleOptions = collect(\App\Enums\StoreRole::assignable())->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all();
@endphp

@section('title', 'Staff')
@section('heading', 'Staff')

@section('content')
    <div class="grid gap-6 xl:grid-cols-[1fr_22rem]">
        <div class="space-y-6">
            {{-- Team --}}
            <x-card padding="p-0" class="overflow-hidden">
                <div class="border-b border-line/70 px-5 py-4">
                    <p class="font-semibold">Team <span class="text-sm font-normal text-muted">· {{ $members->count() }}</span></p>
                </div>
                <ul class="divide-y divide-line/60">
                    @foreach ($members as $member)
                        @php $role = \App\Enums\StoreRole::from($member->pivot->role); @endphp
                        <li class="flex flex-wrap items-center gap-3 px-5 py-4">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary-100 font-bold text-primary-700">{{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium">{{ $member->name }} @if ($member->is($me))<span class="text-xs font-normal text-muted">(you)</span>@endif</p>
                                <p class="truncate text-xs text-muted">{{ $member->email }} · joined {{ $member->pivot->created_at?->format('d M Y') }}</p>
                            </div>

                            @if ($role === \App\Enums\StoreRole::Owner || $member->is($me))
                                <x-badge :variant="$role->color()">{{ $role->label() }}</x-badge>
                            @else
                                <form method="POST" action="{{ route('admin.staff.role', $member) }}" class="flex items-center gap-1">
                                    @csrf
                                    @method('PATCH')
                                    <select name="role" onchange="this.form.submit()" class="form-control py-1.5 pr-9 text-sm" aria-label="Role of {{ $member->name }}">
                                        @foreach ($roleOptions as $value => $label)
                                            <option value="{{ $value }}" @selected($role->value === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </form>
                                <x-delete-button :action="route('admin.staff.destroy', $member)" :message="'Remove '.$member->name.' from this store? They will be logged out.'" />
                            @endif
                        </li>
                    @endforeach
                </ul>
            </x-card>

            {{-- Pending invites --}}
            @if ($invitations->isNotEmpty())
                <x-card padding="p-0" class="overflow-hidden">
                    <div class="border-b border-line/70 px-5 py-4">
                        <p class="font-semibold">Pending invitations</p>
                    </div>
                    <ul class="divide-y divide-line/60">
                        @foreach ($invitations as $invitation)
                            <li class="flex flex-wrap items-center gap-3 px-5 py-4">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-canvas text-muted"><x-icon name="mail" class="size-4" /></span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-medium">{{ $invitation->email }}</p>
                                    <p class="text-xs text-muted">
                                        {{ $invitation->role->label() }} ·
                                        @if ($invitation->isExpired())
                                            <span class="text-red-600">expired</span>
                                        @else
                                            link works until {{ $invitation->expires_at->format('d M') }}
                                        @endif
                                    </p>
                                </div>
                                <form method="POST" action="{{ route('admin.staff.resend', $invitation) }}">
                                    @csrf
                                    <x-button type="submit" variant="ghost" size="sm">Send again</x-button>
                                </form>
                                <x-delete-button :action="route('admin.staff.revoke', $invitation)" :message="'Cancel the invitation for '.$invitation->email.'?'" />
                            </li>
                        @endforeach
                    </ul>
                </x-card>
            @endif
        </div>

        <div class="space-y-6">
            {{-- Invite form --}}
            <x-card>
                <p class="font-semibold">Invite someone</p>
                <p class="mt-1 text-sm text-muted">They get an email with a link to join this store.</p>

                <form method="POST" action="{{ route('admin.staff.invite') }}" class="mt-5 space-y-4">
                    @csrf
                    <x-input name="email" type="email" label="Email" placeholder="name@example.com" required />
                    <x-select name="role" label="Role" :options="$roleOptions" :value="\App\Enums\StoreRole::Staff->value" required />
                    <x-button type="submit" class="w-full"><x-icon name="mail" class="size-4" /> Send invitation</x-button>
                </form>

                @if (session('invite_link'))
                    <div class="mt-5 rounded-xl bg-primary-50 p-4" x-data="{ copied: false }">
                        <p class="text-xs font-semibold text-primary-800">Invite link (you can also send it by WhatsApp)</p>
                        <div class="mt-2 flex gap-2">
                            <input type="text" readonly value="{{ session('invite_link') }}" x-ref="link" x-on:focus="$el.select()" class="form-control min-w-0 py-1.5 text-xs">
                            <button type="button" class="shrink-0 rounded-lg bg-white px-3 text-primary-700 shadow-soft" aria-label="Copy link"
                                x-on:click="navigator.clipboard.writeText($refs.link.value); copied = true; setTimeout(() => copied = false, 1500)">
                                <x-icon name="copy" class="size-4" x-show="!copied" />
                                <span x-show="copied" x-cloak class="text-xs font-semibold">Copied</span>
                            </button>
                        </div>
                    </div>
                @endif
            </x-card>

            {{-- What each role can do --}}
            <x-card>
                <p class="font-semibold">Roles</p>
                <dl class="mt-4 space-y-3 text-sm">
                    @foreach (\App\Enums\StoreRole::cases() as $role)
                        <div>
                            <dt><x-badge :variant="$role->color()">{{ $role->label() }}</x-badge></dt>
                            <dd class="mt-1 text-muted">{{ $role->description() }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-card>
        </div>
    </div>
@endsection
