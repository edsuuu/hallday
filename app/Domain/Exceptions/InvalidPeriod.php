<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

use DateTimeInterface;
use DomainException;

final class InvalidPeriod extends DomainException
{
    public static function alreadyPassed(DateTimeInterface $startsAt): self
    {
        return new self(sprintf('O dia %s já passou. Escolha de hoje em diante. Festa que já aconteceu, só o gerente registra.', $startsAt->format('d/m/Y')));
    }
}
