<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformAuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['platform_admin_id', 'store_id', 'action', 'details', 'ip'];

    protected function casts(): array
    {
        return ['details' => 'array'];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(PlatformAdmin::class, 'platform_admin_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /** "store.suspended" → "Store suspended" */
    public function label(): string
    {
        return ucfirst(str_replace(['.', '_'], ' ', $this->action));
    }
}
