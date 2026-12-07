<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Images saved before multi-store (demo/products/…, categories/…) move into their store's
 * folder (stores/{id}/demo/products/…), like every new upload, so each store's files sit
 * together and can be copied to S3. Those old files were only ever on the "public" disk.
 * Nothing to do on a fresh install.
 */
return new class extends Migration
{
    public function up(): void
    {
        $disk = Storage::disk('public');

        $move = function (?string $path, int $storeId) use ($disk): ?string {
            if (! $path || Str::startsWith($path, 'stores/')) {
                return null;
            }

            $new = "stores/{$storeId}/{$path}";
            if ($disk->exists($path) && ! $disk->exists($new)) {
                $disk->move($path, $new);
            }

            return $new;
        };

        foreach (['categories' => 'image', 'banners' => 'image'] as $table => $column) {
            DB::table($table)->whereNotNull($column)->where($column, 'not like', 'stores/%')->orderBy('id')
                ->each(function ($row) use ($table, $column, $move) {
                    DB::table($table)->where('id', $row->id)->update([$column => $move($row->{$column}, $row->store_id)]);
                });
        }

        DB::table('product_images')->join('products', 'products.id', '=', 'product_images.product_id')
            ->where('product_images.path', 'not like', 'stores/%')
            ->orderBy('product_images.id')
            ->select('product_images.id', 'product_images.path', 'products.store_id')
            ->each(function ($row) use ($move) {
                DB::table('product_images')->where('id', $row->id)->update(['path' => $move($row->path, $row->store_id)]);
            });

        DB::table('stores')->orderBy('id')->each(function ($store) use ($move) {
            $settings = json_decode($store->settings ?? '{}', true) ?: [];
            if ($new = $move($settings['logo'] ?? null, $store->id)) {
                DB::table('stores')->where('id', $store->id)->update(['settings' => json_encode([...$settings, 'logo' => $new])]);
            }
        });
    }

    public function down(): void
    {
        // Files stay in the store folders; paths in the database already point there
    }
};
