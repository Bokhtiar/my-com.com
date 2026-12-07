<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'price_monthly', 'max_products', 'max_staff', 'custom_domain', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return [
            'price_monthly' => 'decimal:2',
            'max_products' => 'integer',
            'max_staff' => 'integer',
            'custom_domain' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function stores(): HasMany
    {
        return $this->hasMany(Store::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('price_monthly');
    }

    /** Short lines for plan cards */
    public function features(): array
    {
        return [
            $this->max_products === null ? 'Unlimited products' : number_format($this->max_products).' products',
            match ($this->max_staff) {
                null => 'Unlimited team members',
                0 => 'Owner only',
                default => $this->max_staff.' team '.str('member')->plural($this->max_staff),
            },
            $this->custom_domain ? 'Connect your own domain' : 'Free '.config('lavirax.domain').' address',
            'Orders, stock and Cash on Delivery',
        ];
    }
}
