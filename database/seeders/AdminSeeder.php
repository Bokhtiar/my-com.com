<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        // Only creates the first admin; re-running the seeder never resets an existing password
        Admin::firstOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@myecom.test')],
            [
                'name' => 'Admin',
                'password' => env('ADMIN_PASSWORD', 'password'),
            ],
        );
    }
}
