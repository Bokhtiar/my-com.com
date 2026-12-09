<?php

namespace Tests;

use App\Enums\StoreRole;
use App\Enums\StoreStatus;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;
use App\Services\Admin\ProductVariantService;
use App\Tenancy\CurrentStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\URL;

abstract class TestCase extends BaseTestCase
{
    /** Store every test works in (teststore.localhost) */
    protected ?Store $store = null;

    protected function setUp(): void
    {
        parent::setUp();

        if (in_array(RefreshDatabase::class, class_uses_recursive($this), true)) {
            $this->useStore($this->createStore('teststore'));
        }
    }

    /**
     * Each request starts with no store, like a real visit: only the domain
     * (ResolveStore) may decide the store. The test's store comes back afterwards.
     */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $current = app(CurrentStore::class);
        $before = $current->get();
        $current->set(null);

        try {
            return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
        } finally {
            $current->set($before);
        }
    }

    protected function createStore(string $subdomain, array $attributes = []): Store
    {
        return Store::create($attributes + [
            'name' => ucfirst($subdomain),
            'subdomain' => $subdomain,
            'status' => StoreStatus::Trial,
            'trial_ends_at' => now()->addDays(14),
        ]);
    }

    /** Models created next belong to this store, and requests go to its subdomain */
    protected function useStore(Store $store): Store
    {
        app(CurrentStore::class)->set($store);
        URL::forceRootUrl(rtrim($store->url(), '/'));

        return $this->store = $store;
    }

    /** A user who works in the current test store */
    protected function storeUser(array $attributes = [], StoreRole $role = StoreRole::Owner, ?Store $store = null): User
    {
        $user = User::create($attributes + ['name' => 'Admin', 'email' => 'a@test.com', 'password' => 'x']);
        ($store ?? $this->store)->users()->attach($user, ['role' => $role->value]);

        return $user;
    }

    /**
     * Gives a product variants, e.g. ['Size' => ['M', 'L'], 'Color' => ['Red']], with the
     * stock spread evenly over them (first ones get the rest).
     */
    protected function withVariants(Product $product, array $lists, int $stock): Product
    {
        app(ProductVariantService::class)->createFromLists($product, $lists, $stock, 'Test stock');

        return $product->refresh();
    }

    /** A product's variant by its label, e.g. "M / Red" */
    protected function variantOf(Product $product, string $label): ProductVariant
    {
        return $product->variants()->get()->first(fn (ProductVariant $v) => $v->label() === $label)
            ?? throw new \RuntimeException("No variant {$label}");
    }
}
