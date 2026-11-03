<?php

namespace App\Enums;

enum UserStatus: string
{
    case ACTIVE = 'active';
    case SUSPENDED = 'suspended';
    case PENDING_INVITATION = 'pending_invitation';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Active',
            self::SUSPENDED => 'Suspended',
            self::PENDING_INVITATION => 'Pending Invitation',
        };
    }

    public function canLogin(): bool
    {
        return $this === self::ACTIVE;
    }
}
