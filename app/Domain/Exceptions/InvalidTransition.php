<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

use App\Domain\PartyStatus;
use DomainException;

final class InvalidTransition extends DomainException
{
    public static function between(PartyStatus $current, PartyStatus $next): self
    {
        if ($current === $next) {
            return new self(sprintf('A festa já está em "%s".', $current->label()));
        }

        return new self(sprintf('A festa está em "%s" e não pode passar para "%s".', $current->label(), $next->label()));
    }

    public static function cannotReschedule(PartyStatus $current): self
    {
        return new self(sprintf('A festa está em "%s" e não pode ser remarcada.', $current->label()));
    }

    public static function notStarted(): self
    {
        return new self('A festa só pode ser marcada como realizada depois do início.');
    }
}
