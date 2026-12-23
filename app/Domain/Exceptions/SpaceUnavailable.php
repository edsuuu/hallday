<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

use DateTimeInterface;
use DomainException;

final class SpaceUnavailable extends DomainException
{
    public static function takenBy(string $title, DateTimeInterface $startsAt, DateTimeInterface $endsAt): self
    {
        return new self(sprintf(
            'Espaço ocupado por "%s", de %s a %s.',
            $title,
            $startsAt->format('d/m/Y H:i'),
            $endsAt->format('d/m/Y H:i'),
        ));
    }

    public static function justReleased(): self
    {
        return new self('Outra festa disputava este horário e saiu agora. Tente de novo.');
    }
}
