<?php

namespace App\Services\Customer;

use App\Models\Customer;
use App\Models\Order;
use App\Tenancy\CurrentStore;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Shop customer accounts (optional: guests can still order). Login with mobile number + password.
 * Only this store's customers exist here (BelongsToStore), so the same number can have
 * a different account in another shop.
 */
class AccountService
{
    private const MAX_ATTEMPTS = 5;

    public function __construct(private CartService $cart, private CurrentStore $store, private WishlistService $wishlist) {}

    public function register(array $data): Customer
    {
        $customer = Customer::create($data);

        Auth::guard('customer')->login($customer, remember: true);
        session()->regenerate();
        $this->cart->attachTo($customer);
        $this->wishlist->savePending($customer);

        return $customer;
    }

    public function login(string $phone, string $password, bool $remember, string $ip): void
    {
        $key = 'customer|'.$this->store->id().'|'.$phone.'|'.$ip;

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'phone' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        if (! Auth::guard('customer')->attempt(['phone' => $phone, 'password' => $password], $remember)) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages(['phone' => 'Wrong mobile number or password.']);
        }

        RateLimiter::clear($key);
        session()->regenerate();
        $this->cart->attachTo(Auth::guard('customer')->user());
        $this->wishlist->savePending(Auth::guard('customer')->user());
    }

    /** Logs out only the customer; a shop admin logged in on the same browser stays logged in */
    public function logout(): void
    {
        Auth::guard('customer')->logout();
        $this->cart->forgetBrowserCart();
        session()->forget(['checkout', 'placed_orders']);
        session()->regenerateToken();
    }

    /** Password changes only when a new one is given */
    public function update(Customer $customer, array $data): void
    {
        $customer->update([
            'name' => $data['name'],
            'email' => $data['email'],
            ...(empty($data['password']) ? [] : ['password' => $data['password']]),
        ]);
    }

    public function orders(Customer $customer): LengthAwarePaginator
    {
        return $customer->orders()->withCount('items')->latest('id')->paginate(10);
    }

    public function order(Customer $customer, Order $order): Order
    {
        abort_unless($order->customer_id === $customer->id, 404);

        return $order->load('items');
    }
}
