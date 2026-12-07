<?php

namespace App\Services\Platform;

use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SignupService
{
    public function __construct(private StoreProvisioningService $provisioning) {}

    /**
     * New account + its first store, then logs in on the platform.
     *
     * @param  array{name: string, email: string, password: string, store_name: string, subdomain: string}  $data
     */
    public function register(array $data): Store
    {
        [$user, $store] = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            return [$user, $this->provisioning->create($user, $data['store_name'], $data['subdomain'])];
        });

        Auth::guard('web')->login($user);
        session()->regenerate();

        return $store;
    }
}
