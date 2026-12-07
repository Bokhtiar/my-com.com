<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(SuperAdminSeeder::class);
        $this->call(PlanSeeder::class);
        $this->call(StoreSeeder::class);

        // Sample categories, products, banners and orders for the first store (local development only)
        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
        }
    }
}
