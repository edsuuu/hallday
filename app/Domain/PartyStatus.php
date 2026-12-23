<?php

declare(strict_types=1);

namespace App\Domain;

enum PartyStatus: string
{
    case Quote = 'quote';
    case Held = 'held';
    case Confirmed = 'confirmed';
    case Done = 'done';
    case Cancelled = 'cancelled';

    public function canBecome(self $next): bool
    {
        return match ($this) {
            self::Quote => in_array($next, [self::Held, self::Cancelled], true),
            self::Held => in_array($next, [self::Quote, self::Confirmed, self::Cancelled], true),
            self::Confirmed => in_array($next, [self::Done, self::Cancelled], true),
            self::Done, self::Cancelled => false,
        };
    }

    public function occupiesSpace(): bool
    {
        return in_array($this, [self::Held, self::Confirmed, self::Done], true);
    }

    public function isEditable(): bool
    {
        return in_array($this, [self::Quote, self::Held], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Quote => 'Orçamento',
            self::Held => 'Pré-reserva',
            self::Confirmed => 'Confirmada',
            self::Done => 'Realizada',
            self::Cancelled => 'Cancelada',
        };
    }
}
