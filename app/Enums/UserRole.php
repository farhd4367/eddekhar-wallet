<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case User  = 'user';

    public function isAdmin(): bool
    {
        return $this === self::Admin;
    }

    public function label(): string
    {
        return match($this) {
            self::Admin => 'Administrator',
            self::User  => 'Employee User',
        };
    }
}
