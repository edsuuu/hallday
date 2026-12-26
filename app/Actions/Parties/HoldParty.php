<?php

declare(strict_types=1);

namespace App\Actions\Parties;

use App\Domain\Exceptions\InvalidPeriod;
use App\Domain\Exceptions\InvalidTransition;
use App\Domain\Exceptions\SpaceUnavailable;
use App\Domain\PartyStatus;
use App\Models\Party;
use App\Models\PartyLog;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class HoldParty
{
    use OccupiesSlots;

    /**
     * @throws SpaceUnavailable
     * @throws InvalidTransition
     * @throws InvalidPeriod
     */
    public function handle(Party $party, User $actor, ?DateTimeInterface $holdUntil): Party
    {
        try {
            return DB::transaction(function () use ($party, $actor, $holdUntil): Party {
                $fresh = Party::query()->findOrFail($party->id);

                if (! $fresh->status->canBecome(PartyStatus::Held)) {
                    throw InvalidTransition::between($fresh->status, PartyStatus::Held);
                }

                if (Gate::forUser($actor)->denies('book-date', $fresh->starts_at)) {
                    throw InvalidPeriod::alreadyPassed($fresh->starts_at);
                }

                $this->occupy($fresh);

                $fresh->update(['status' => PartyStatus::Held, 'hold_until' => $holdUntil]);

                PartyLog::record($fresh, $actor, 'held', ['hold_until' => $holdUntil?->format('Y-m-d')]);

                return $fresh;
            });
        } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
            $fresh = Party::query()->findOrFail($party->id);

            throw $this->spaceUnavailable($uniqueConstraintViolationException, $fresh->id, $fresh->space_id, $fresh->starts_at, $fresh->ends_at);
        }
    }
}
