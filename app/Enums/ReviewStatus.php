<?php

namespace App\Enums;

enum ReviewStatus: string
{
    case Pending = 'pending';     // waiting for the owner
    case Approved = 'approved';   // shown on the shop, counts in the rating
    case Hidden = 'hidden';       // not shown, not counted

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** Badge variant used by <x-badge> */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'success',
            self::Hidden => 'neutral',
        };
    }
}
