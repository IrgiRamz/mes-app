<?php

namespace App\Enums;

enum RoleName: string
{
    case Admin = 'Admin';
    case Staff = 'Staff/User';

    public static function isSystem(string $name): bool
    {
        return self::tryFrom($name) !== null;
    }
}
