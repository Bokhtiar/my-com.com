<?php

namespace App\Services\Admin;

use App\Tenancy\CurrentStore;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthService
{
    private const MAX_ATTEMPTS = 5;

    public function __construct(private CurrentStore $store) {}

    public function login(string $email, string $password, bool $remember, string $ip): void
    {
        $key = 'admin|'.$this->store->id().'|'.Str::lower($email).'|'.$ip;

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'email' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        // Right password but not working in this store counts as a wrong login (does not reveal the account)
        $guard = Auth::guard('admin');
        $user = $guard->validate(['email' => $email, 'password' => $password]) ? $guard->getLastAttempted() : null;

        if (! $user || ! $user->belongsToStore($this->store->get())) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        $guard->login($user, $remember);
        RateLimiter::clear($key);
        session()->regenerate();
        session()->forget('support_viewer'); // a normal login is never "support viewing"
    }

    public function logout(): void
    {
        Auth::guard('admin')->logout();
        session()->invalidate();
        session()->regenerateToken();
    }
}
