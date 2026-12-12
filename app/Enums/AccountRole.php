<?php

namespace App\Enums;

enum AccountRole: string
{
    case Agent = 'agent';
    case Administrator = 'administrator';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function isAdministrator(): bool
    {
        return $this === self::Administrator;
    }
}
