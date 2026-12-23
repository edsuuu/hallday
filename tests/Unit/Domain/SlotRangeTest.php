<?php

declare(strict_types=1);

use App\Domain\Exceptions\InvalidPeriod;
use App\Domain\SlotRange;

/**
 * @return list<int>
 */
function slotsBetween(string $startsAt, string $endsAt, string $timezone = 'America/Sao_Paulo'): array
{
    $zone = new DateTimeZone($timezone);

    return SlotRange::slots(new DateTimeImmutable($startsAt, $zone), new DateTimeImmutable($endsAt, $zone));
}

test('ocupa um slot por meia hora, sem o do fim', function (): void {
    expect(slotsBetween('1970-01-01 00:00', '1970-01-01 02:00', 'UTC'))->toBe([0, 1, 2, 3]);
});

test('períodos encostados não têm slot em comum', function (): void {
    expect(array_intersect(
        slotsBetween('2027-03-06 14:00', '2027-03-06 18:00'),
        slotsBetween('2027-03-06 18:00', '2027-03-06 23:00'),
    ))->toBe([]);
});

test('meia-noite e virada de ano não quebram a sequência', function (): void {
    $slots = slotsBetween('2026-12-31 20:00', '2027-01-01 02:00');

    expect($slots)->toHaveCount(12)->and(end($slots) - $slots[0])->toBe(11);
});

test('horário fora da grade é inválido, não conflito', function (string $startsAt, string $endsAt): void {
    expect(fn (): array => slotsBetween($startsAt, $endsAt))->toThrow(InvalidPeriod::class, 'use hora cheia ou meia hora');
})->with([
    ['2027-03-06 18:15', '2027-03-06 23:00'],
    ['2027-03-06 18:00', '2027-03-06 18:15'],
    ['2027-03-06 18:00:01', '2027-03-06 23:00'],
]);

test('fim igual ou anterior ao início é inválido', function (string $endsAt): void {
    expect(fn (): array => slotsBetween('2027-03-06 18:00', $endsAt))->toThrow(InvalidPeriod::class, 'depois do início');
})->with(['2027-03-06 18:00', '2027-03-06 17:30']);

test('aceita até 72 horas', function (): void {
    expect(slotsBetween('2027-03-05 18:00', '2027-03-08 18:00'))->toHaveCount(144)
        ->and(fn (): array => slotsBetween('2027-03-05 18:00', '2027-03-08 18:30'))->toThrow(InvalidPeriod::class, '72 horas');
});
