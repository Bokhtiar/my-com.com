<?php

namespace App\Services\SuperAdmin;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthService
{
    private const MAX_ATTEMPTS = 5;

    public function __construct(private AuditService $audit) {}

    public function login(string $email, string $password, string $ip): void
    {
        $key = 'super|'.Str::lower($email).'|'.$ip;

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'email' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        // No "remember me" for the most powerful account
        if (! Auth::guard('super')->attempt(['email' => $email, 'password' => $password])) {
            RateLimiter::hit($key, 300);

            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }

        RateLimiter::clear($key);
        session()->regenerate();
        $this->audit->log('admin.login');
    }

    public function logout(): void
    {
        Auth::guard('super')->logout();
        session()->invalidate();
        session()->regenerateToken();
    }
}
