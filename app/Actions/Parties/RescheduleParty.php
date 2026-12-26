<?php

declare(strict_types=1);

namespace App\Actions\Parties;

use App\Domain\Exceptions\InvalidPeriod;
use App\Domain\Exceptions\InvalidTransition;
use App\Domain\Exceptions\SpaceUnavailable;
use App\Domain\PartyStatus;
use App\Domain\SlotRange;
use App\Models\Party;
use App\Models\PartyLog;
use App\Models\Space;
use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class RescheduleParty
{
    use OccupiesSlots;

    /**
     * Única action que muda período e espaço. Na pré-reserva os slots antigos
     * saem e os novos entram na mesma transação: se o índice recusar, a festa
     * continua como estava.
     *
     * @throws SpaceUnavailable
     * @throws InvalidTransition
     * @throws InvalidPeriod
     * @throws ValidationException
     */
    public function handle(Party $party, User $actor, int $spaceId, DateTimeInterface $startsAt, DateTimeInterface $endsAt): Party
    {
        $startsAt = CarbonImmutable::instance($startsAt)->setTimezone(date_default_timezone_get());
        $endsAt = CarbonImmutable::instance($endsAt)->setTimezone(date_default_timezone_get());

        SlotRange::slots($startsAt, $endsAt);

        try {
            return DB::transaction(function () use ($party, $actor, $spaceId, $startsAt, $endsAt): Party {
                $fresh = Party::with('space')->findOrFail($party->id);

                if (! $fresh->status->isEditable()) {
                    throw InvalidTransition::cannotReschedule($fresh->status);
                }

                if ($fresh->space_id === $spaceId && $fresh->starts_at->equalTo($startsAt) && $fresh->ends_at->equalTo($endsAt)) {
                    return $fresh;
                }

                if (Gate::forUser($actor)->denies('book-date', $startsAt)) {
                    throw InvalidPeriod::alreadyPassed($startsAt);
                }

                $space = Space::query()->find($spaceId);

                if (is_null($space) || (! $space->active && $space->id !== $fresh->space_id)) {
                    throw ValidationException::withMessages(['space_id' => 'Escolha um espaço ativo.']);
                }

                $from = $this->snapshot($fresh->space->name, $fresh->starts_at, $fresh->ends_at);

                $fresh->update(['space_id' => $space->id, 'starts_at' => $startsAt, 'ends_at' => $endsAt]);
                $fresh->setRelation('space', $space);

                if ($fresh->status === PartyStatus::Held) {
                    $fresh->occupancies()->delete();
                    $this->occupy($fresh);
                }

                PartyLog::record($fresh, $actor, 'rescheduled', ['from' => $from, 'to' => $this->snapshot($space->name, $startsAt, $endsAt)]);

                return $fresh;
            });
        } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
            throw $this->spaceUnavailable($uniqueConstraintViolationException, $party->id, $spaceId, $startsAt, $endsAt);
        }
    }

    /**
     * O histórico guarda o nome do espaço da época: renomear depois não reescreve o passado.
     *
     * @return array{space: string, starts_at: string, ends_at: string}
     */
    private function snapshot(string $space, DateTimeInterface $startsAt, DateTimeInterface $endsAt): array
    {
        return ['space' => $space, 'starts_at' => $startsAt->format('Y-m-d H:i'), 'ends_at' => $endsAt->format('Y-m-d H:i')];
    }
}
