<?php

namespace App\Enums;

enum StoreStatus: string
{
    case Trial = 'trial';
    case Active = 'active';
    case PastDue = 'past_due';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::PastDue => 'Payment due',
            default => ucfirst($this->value),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Trial => 'info',
            self::Active => 'success',
            self::PastDue => 'warning',
            self::Suspended => 'danger',
        };
    }
}
