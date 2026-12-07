@extends('admin.layouts.app')

@section('title', 'My profile')
@section('heading', 'My profile')

@section('content')
    <form method="POST" action="{{ route('admin.profile.update') }}">
        @csrf
        @method('PUT')

        <x-card class="max-w-2xl space-y-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-input name="name" label="Name" :value="$user->name" autocomplete="name" required />
                <x-input name="email" type="email" label="Email (login)" :value="$user->email" autocomplete="email" required />
            </div>

            <div class="border-t border-line/70 pt-5">
                <p class="font-semibold">Change password</p>
                <p class="mt-1 text-sm text-muted">Leave empty to keep your current password.</p>
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    <x-input name="password" type="password" label="New password" autocomplete="new-password" hint="At least 8 characters." />
                    <x-input name="password_confirmation" type="password" label="New password again" autocomplete="new-password" />
                </div>
            </div>

            <div class="border-t border-line/70 pt-5">
                <x-input name="current_password" type="password" label="Current password" autocomplete="current-password"
                    hint="Needed only when you change your email or password." />
            </div>

            <div class="border-t border-line/70 pt-5">
                <x-button type="submit">Save changes</x-button>
            </div>
        </x-card>
    </form>
@endsection
