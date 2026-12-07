<?php

namespace App\Models\Concerns;

use App\Models\Store;
use App\Tenancy\CurrentStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Keeps each store's rows apart.
 *  - Every query only sees the current store's rows (global scope "store").
 *  - New rows get the current store's id automatically.
 * With no current store (console, platform pages) nothing is filtered.
 */
trait BelongsToStore
{
    public static function bootBelongsToStore(): void
    {
        static::addGlobalScope('store', function (Builder $query) {
            $storeId = app(CurrentStore::class)->id();

            if ($storeId !== null) {
                $query->where($query->qualifyColumn('store_id'), $storeId);
            }
        });

        static::creating(function ($model) {
            $model->store_id ??= app(CurrentStore::class)->id();
        });
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
