<?php

namespace App\Models;

use App\Enums\StoreRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * A person who runs one or more stores (owner, manager or staff).
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** store id => role, so permission checks on one page ask the database once */
    private array $storeRoles = [];

    public function stores(): BelongsToMany
    {
        return $this->belongsToMany(Store::class)->withPivot('role')->withTimestamps();
    }

    /** Role in a store, or null when the user does not work there */
    public function roleIn(Store $store): ?StoreRole
    {
        if (! array_key_exists($store->id, $this->storeRoles)) {
            $role = $this->stores()->whereKey($store->id)->value('store_user.role');
            $this->storeRoles[$store->id] = $role ? StoreRole::from($role) : null;
        }

        return $this->storeRoles[$store->id];
    }

    /** Call after this user's role changes */
    public function forgetStoreRoles(): void
    {
        $this->storeRoles = [];
    }

    public function belongsToStore(Store $store): bool
    {
        return $this->roleIn($store) !== null;
    }
}
