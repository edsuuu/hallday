<?php

declare(strict_types=1);

namespace App\Actions\Parties;

use App\Domain\Exceptions\InvalidTransition;
use App\Domain\PartyStatus;
use App\Models\Party;
use App\Models\PartyLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CompleteParty
{
    /**
     * Os slots ficam: a festa realizada continua ocupando o período dela.
     *
     * @throws InvalidTransition
     */
    public function handle(Party $party, User $actor): Party
    {
        return DB::transaction(function () use ($party, $actor): Party {
            $fresh = Party::query()->findOrFail($party->id);

            if (! $fresh->status->canBecome(PartyStatus::Done)) {
                throw InvalidTransition::between($fresh->status, PartyStatus::Done);
            }

            if ($fresh->starts_at->isFuture()) {
                throw InvalidTransition::notStarted();
            }

            $fresh->update(['status' => PartyStatus::Done]);

            PartyLog::record($fresh, $actor, 'completed');

            return $fresh;
        });
    }
}
