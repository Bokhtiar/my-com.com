<?php

namespace Database\Seeders;

use App\Enums\StoreRole;
use App\Enums\StoreStatus;
use App\Models\Store;
use App\Models\User;
use App\Tenancy\CurrentStore;
use Illuminate\Database\Seeder;

/**
 * The first store ("My Ecom" at myecom.{domain}) and its owner.
 * Safe to re-run: never resets an existing password or store.
 */
class StoreSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::firstOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@myecom.test')],
            ['name' => 'Admin', 'password' => env('ADMIN_PASSWORD', 'password')],
        );

        $shop = config('shop');
        $store = Store::firstOrCreate(['subdomain' => 'myecom'], [
            'name' => 'My Ecom',
            'status' => StoreStatus::Trial,
            'trial_ends_at' => now()->addDays(config('lavirax.trial_days')),
            'settings' => [
                'phone' => $shop['contact']['phone'],
                'email' => $shop['contact']['email'],
                'address' => $shop['contact']['address'],
                'delivery_inside_dhaka' => $shop['delivery_charge']['inside_dhaka'],
                'delivery_outside_dhaka' => $shop['delivery_charge']['outside_dhaka'],
            ],
        ]);

        $store->users()->syncWithoutDetaching([$owner->id => ['role' => StoreRole::Owner->value]]);

        // Seeders after this one (DemoSeeder) fill this store
        app(CurrentStore::class)->set($store);
    }
}
