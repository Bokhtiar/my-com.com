<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AdminSeeder::class);

        // Sample categories, products and banners for local development only
        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
        }
    }
}
