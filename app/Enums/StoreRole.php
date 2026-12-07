<?php

namespace App\Enums;

enum StoreRole: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case Staff = 'staff';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function description(): string
    {
        return match ($this) {
            self::Owner => 'Everything, including staff, settings and billing',
            self::Manager => 'Orders, stock, products, categories, banners and sales reports',
            self::Staff => 'Orders and stock only',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Owner => 'primary',
            self::Manager => 'info',
            self::Staff => 'neutral',
        };
    }

    /** @return list<Permission> */
    public function permissions(): array
    {
        return match ($this) {
            self::Owner => Permission::cases(),
            self::Manager => [Permission::Orders, Permission::Stock, Permission::Catalog, Permission::Reports],
            self::Staff => [Permission::Orders, Permission::Stock],
        };
    }

    public function allows(Permission $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }

    /** Roles an owner can give to people they invite */
    public static function assignable(): array
    {
        return [self::Manager, self::Staff];
    }
}
