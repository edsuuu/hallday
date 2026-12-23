<?php

declare(strict_types=1);

namespace App\Domain;

enum UserRole: string
{
    case Manager = 'manager';
    case Attendant = 'attendant';

    public function label(): string
    {
        return match ($this) {
            self::Manager => 'Gerente',
            self::Attendant => 'Atendente',
        };
    }
}
