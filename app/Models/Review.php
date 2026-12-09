<?php

namespace App\Models;

use App\Enums\ReviewStatus;
use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A customer's star rating and comment on a product they received. Status changes through ReviewService. */
class Review extends Model
{
    use BelongsToStore;

    protected $fillable = ['product_id', 'customer_id', 'name', 'rating', 'comment', 'status'];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'status' => ReviewStatus::class,
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function scopeApproved(Builder $query): void
    {
        $query->where('status', ReviewStatus::Approved->value);
    }
}
