<?php

namespace App\Services\Platform;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Login on the main site (lavirax.com). Store admin panels have their own login (Admin\AuthService).
 */
class AuthService
{
    private const MAX_ATTEMPTS = 5;

    public function login(string $email, string $password, bool $remember, string $ip): void
    {
        $key = 'platform|'.Str::lower($email).'|'.$ip;

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'email' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        if (! Auth::guard('web')->attempt(['email' => $email, 'password' => $password], $remember)) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }

        RateLimiter::clear($key);
        session()->regenerate();
    }

    public function logout(): void
    {
        Auth::guard('web')->logout();
        session()->invalidate();
        session()->regenerateToken();
    }
}
