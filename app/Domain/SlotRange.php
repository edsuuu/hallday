<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Exceptions\InvalidPeriod;
use DateTimeInterface;

final class SlotRange
{
    public const int SECONDS_PER_SLOT = 1800;

    public const int MAX_SLOTS = 144;

    /**
     * @return non-empty-list<int>
     *
     * @throws InvalidPeriod
     */
    public static function slots(DateTimeInterface $startsAt, DateTimeInterface $endsAt): array
    {
        $start = $startsAt->getTimestamp();
        $end = $endsAt->getTimestamp();

        if ($start % self::SECONDS_PER_SLOT !== 0 || $end % self::SECONDS_PER_SLOT !== 0) {
            throw new InvalidPeriod('Horário inválido: use hora cheia ou meia hora no início e no fim.');
        }

        if ($end <= $start) {
            throw new InvalidPeriod('Horário inválido: o fim precisa ser depois do início.');
        }

        $first = intdiv($start, self::SECONDS_PER_SLOT);
        $last = intdiv($end - 1, self::SECONDS_PER_SLOT);

        if ($last - $first >= self::MAX_SLOTS) {
            throw new InvalidPeriod('Horário inválido: uma festa pode ter no máximo 72 horas.');
        }

        return range($first, $last);
    }
}
