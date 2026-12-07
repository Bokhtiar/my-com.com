<?php

namespace App\Models;

use App\Enums\StoreRole;
use App\Enums\StoreStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Store extends Model
{
    protected $fillable = ['name', 'subdomain', 'custom_domain', 'domain_token', 'domain_verified_at', 'domain_checked_at', 'status', 'trial_ends_at', 'plan_id', 'plan_ends_at', 'settings'];

    protected function casts(): array
    {
        return [
            'status' => StoreStatus::class,
            'trial_ends_at' => 'datetime',
            'plan_ends_at' => 'datetime',
            'domain_verified_at' => 'datetime',
            'domain_checked_at' => 'datetime',
            'settings' => 'array',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    public function owners(): BelongsToMany
    {
        return $this->users()->wherePivot('role', StoreRole::Owner->value);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /** When the trial or paid period ended (start of the grace days), or null while it still runs */
    public function paidUntil(): ?Carbon
    {
        return $this->plan_id ? $this->plan_ends_at : $this->trial_ends_at;
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(StoreInvitation::class);
    }

    /** One shop setting (phone, address, delivery charges…) */
    public function setting(string $key, mixed $default = null): mixed
    {
        return data_get($this->settings, $key, $default);
    }

    /** Own domain, connected and checked */
    public function hasDomain(): bool
    {
        return $this->custom_domain !== null && $this->domain_verified_at !== null;
    }

    public function subdomainHost(): string
    {
        return $this->subdomain.'.'.config('lavirax.domain');
    }

    /** Store home page: own domain once it is verified, otherwise the subdomain */
    public function url(string $path = ''): string
    {
        $host = $this->hasDomain() ? $this->custom_domain : $this->subdomainHost();
        $port = config('lavirax.port') ? ':'.config('lavirax.port') : '';

        return config('lavirax.scheme').'://'.$host.$port.'/'.ltrim($path, '/');
    }
}
