<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use App\Services\Admin\AuthService;
use App\Services\StoreEntryService;
use App\Tenancy\CurrentStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private AuthService $auth) {}

    public function create(): View
    {
        return view('admin.auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $this->auth->login($request->email, $request->password, $request->boolean('remember'), $request->ip());

        return redirect()->intended(route('admin.dashboard'))->with('success', 'Welcome back!');
    }

    /** One-time link from the main site ("My stores" → Open admin) */
    public function enter(string $token, StoreEntryService $entry, CurrentStore $store): RedirectResponse
    {
        $path = $entry->enter($token, $store->get());

        return $path
            ? redirect($path)
            : redirect()->route('admin.login')->with('error', 'This login link has expired. Please log in.');
    }

    public function destroy(): RedirectResponse
    {
        $this->auth->logout();

        return redirect()->route('admin.login')->with('success', 'You have been logged out.');
    }
}
