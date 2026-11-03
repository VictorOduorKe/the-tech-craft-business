<?php

namespace App\Enums;

enum UserRole: string
{
    case SUPER_ADMIN = 'super_admin';
    case ADMIN = 'admin';
    case COLLABORATOR = 'collaborator';
    case PARTNER = 'partner';

    public function label(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'Super Administrator',
            self::ADMIN => 'Administrator',
            self::COLLABORATOR => 'Technical Collaborator',
            self::PARTNER => 'Business Partner',
        };
    }

    public function isAdministrative(): bool
    {
        return in_array($this, [self::SUPER_ADMIN, self::ADMIN], true);
    }
}
