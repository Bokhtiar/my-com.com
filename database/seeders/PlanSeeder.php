<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

/**
 * Starting plans. Prices are placeholders — change them in the super admin (Plans).
 * Re-running never overwrites a plan that already exists.
 */
class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            ['Starter', 'starter', 'For a new small shop', 500, 50, 1, false],
            ['Business', 'business', 'For a growing shop with a team', 1000, 500, 5, true],
            ['Pro', 'pro', 'No limits', 2000, null, null, true],
        ];

        foreach ($plans as $i => [$name, $slug, $description, $price, $products, $staff, $domain]) {
            Plan::firstOrCreate(['slug' => $slug], [
                'name' => $name,
                'description' => $description,
                'price_monthly' => $price,
                'max_products' => $products,
                'max_staff' => $staff,
                'custom_domain' => $domain,
                'sort_order' => $i,
            ]);
        }
    }
}
