<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\LoginRequest;
use App\Http\Requests\Customer\RegisterRequest;
use App\Http\Requests\Customer\UpdateAccountRequest;
use App\Models\Order;
use App\Services\Customer\AccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __construct(private AccountService $accounts) {}

    public function login(): View
    {
        return view('customer.account.login');
    }

    public function authenticate(LoginRequest $request): RedirectResponse
    {
        $this->accounts->login($request->validated('phone'), $request->validated('password'), $request->boolean('remember'), $request->ip());

        return redirect()->intended(route('account.index'))->with('success', 'Welcome back, '.$request->user('customer')->name.'!');
    }

    public function register(): View
    {
        return view('customer.account.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $customer = $this->accounts->register($request->validated());

        return redirect()->intended(route('account.index'))->with('success', "Welcome, {$customer->name}! Your account is ready.");
    }

    public function logout(): RedirectResponse
    {
        $this->accounts->logout();

        return redirect()->route('home')->with('success', 'You are logged out.');
    }

    public function index(Request $request): View
    {
        $customer = $request->user('customer');

        return view('customer.account.index', ['customer' => $customer, 'orders' => $this->accounts->orders($customer)]);
    }

    public function update(UpdateAccountRequest $request): RedirectResponse
    {
        $this->accounts->update($request->user('customer'), $request->validated());

        return back()->with('success', 'Your details are saved.');
    }

    public function order(Request $request, Order $order): View
    {
        return view('customer.account.order', ['order' => $this->accounts->order($request->user('customer'), $order)]);
    }
}
