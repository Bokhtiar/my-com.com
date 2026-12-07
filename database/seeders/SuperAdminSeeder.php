<?php

namespace Database\Seeders;

use App\Models\PlatformAdmin;
use Illuminate\Database\Seeder;

/**
 * First Lavirax super admin. Re-running never resets an existing password.
 */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        PlatformAdmin::firstOrCreate(
            ['email' => env('SUPER_ADMIN_EMAIL', 'lavirax@superadmin.com')],
            ['name' => 'Lavirax Admin', 'password' => env('SUPER_ADMIN_PASSWORD', 'password')],
        );
    }
}
