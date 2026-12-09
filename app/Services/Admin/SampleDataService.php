<?php

namespace App\Services\Admin;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Tenancy\CurrentStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * The sample products, categories and banner a new store starts with (is_sample = true).
 */
class SampleDataService
{
    public function __construct(private CurrentStore $store) {}

    public function count(): int
    {
        return Product::where('is_sample', true)->count() + Banner::where('is_sample', true)->count();
    }

    /**
     * Deletes all sample rows. A sample category the owner has put own products into
     * is kept (and is no longer marked as sample). The shared pictures (sample/…) stay;
     * stores/{id}/sample is only there in stores opened before they were shared.
     */
    public function remove(): void
    {
        DB::transaction(function () {
            Product::where('is_sample', true)->get()->each->delete();
            Banner::where('is_sample', true)->delete();

            Category::where('is_sample', true)->whereDoesntHave('products')->delete();
            Category::where('is_sample', true)->update(['is_sample' => false]);
        });

        Storage::deleteDirectory("stores/{$this->store->id()}/sample");
    }
}
