<?php

namespace Tests\Feature;

use App\Enums\StoreRole;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Tenancy\CurrentStore;
use Database\Seeders\DemoSeeder;
use Database\Seeders\StoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_fresh_install_creates_first_store_with_owner_and_demo_data(): void
    {
        Storage::fake('public');
        app(CurrentStore::class)->set(null);

        $this->seed(StoreSeeder::class);
        $this->seed(DemoSeeder::class);

        $store = Store::firstWhere('subdomain', 'myecom');
        $this->assertSame('My Ecom', $store->name);
        $this->assertSame(StoreRole::Owner, $store->owners()->first()->roleIn($store));
        $this->assertSame(24, Product::where('store_id', $store->id)->count());
        $this->assertGreaterThan(0, Order::where('store_id', $store->id)->count());
        $this->assertSame(0, Product::where('store_id', $this->store->id)->count(), 'Other stores stay empty');

        // Re-running does not duplicate anything
        $this->seed(StoreSeeder::class);
        $this->assertSame(1, Store::where('subdomain', 'myecom')->count());
        $this->assertSame(1, $store->users()->count());
    }
}
