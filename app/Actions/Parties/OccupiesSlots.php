<?php

declare(strict_types=1);

namespace App\Actions\Parties;

use App\Domain\Exceptions\InvalidPeriod;
use App\Domain\Exceptions\SpaceUnavailable;
use App\Domain\SlotRange;
use App\Models\Occupancy;
use App\Models\Party;
use App\Models\Space;
use DateTimeInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Log;

trait OccupiesSlots
{
    /**
     * Não consulta antes se o espaço está livre: quem decide é o índice único de
     * occupancies, que vale também para dois pedidos no mesmo instante.
     *
     * @throws UniqueConstraintViolationException
     * @throws InvalidPeriod
     */
    private function occupy(Party $party): void
    {
        $rows = [];

        foreach (SlotRange::slots($party->starts_at, $party->ends_at) as $slot) {
            $rows[] = ['space_id' => $party->space_id, 'party_id' => $party->id, 'slot' => $slot];
        }

        Occupancy::query()->insert($rows);
    }

    /**
     * Para chamar fora da transação, já desfeita, com o período que foi recusado.
     *
     * @throws InvalidPeriod
     */
    private function spaceUnavailable(
        UniqueConstraintViolationException $uniqueConstraintViolationException,
        int $partyId,
        int $spaceId,
        DateTimeInterface $startsAt,
        DateTimeInterface $endsAt,
    ): SpaceUnavailable {
        Log::channel('daily')->info('[INFO] reserva recusada: espaço ocupado', [
            'party_id' => $partyId,
            'message' => $uniqueConstraintViolationException->getMessage(),
        ]);

        $conflict = Space::query()->findOrFail($spaceId)->conflictingParty($startsAt, $endsAt, $partyId);

        return is_null($conflict)
            ? SpaceUnavailable::justReleased()
            : SpaceUnavailable::takenBy($conflict->title, $conflict->starts_at, $conflict->ends_at);
    }
}
