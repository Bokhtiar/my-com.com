<?php

namespace App\Models;

use App\Enums\StoreRole;
use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreInvitation extends Model
{
    use BelongsToStore;

    protected $fillable = ['email', 'role', 'token', 'invited_by', 'expires_at'];

    protected $hidden = ['token'];

    protected function casts(): array
    {
        return [
            'role' => StoreRole::class,
            'expires_at' => 'datetime',
        ];
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function scopeValid(Builder $query): void
    {
        $query->where('expires_at', '>', now());
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }
}
