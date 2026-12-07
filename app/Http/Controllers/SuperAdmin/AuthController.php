<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\LoginRequest;
use App\Services\SuperAdmin\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private AuthService $auth) {}

    public function create(): View
    {
        return view('super-admin.auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $this->auth->login($request->validated('email'), $request->validated('password'), $request->ip());

        return redirect()->intended(route('super.dashboard'));
    }

    public function destroy(): RedirectResponse
    {
        $this->auth->logout();

        return redirect()->route('super.login')->with('success', 'Logged out.');
    }
}
