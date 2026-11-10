<?php

namespace App\Enums;

enum UserStatus: string
{
    case ACTIVE = 'active';
    case SUSPENDED = 'suspended';
    case BLOCKED = 'blocked';
    case PENDING_INVITATION = 'pending_invitation';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Active',
            self::SUSPENDED => 'Suspended',
            self::BLOCKED => 'Blocked',
            self::PENDING_INVITATION => 'Pending Invitation',
        };
    }

    public function canLogin(): bool
    {
        return $this === self::ACTIVE;
    }

    public function isBlocked(): bool
    {
        return in_array($this, [self::BLOCKED, self::SUSPENDED], true);
    }
}
