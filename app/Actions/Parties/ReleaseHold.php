<?php

declare(strict_types=1);

namespace App\Actions\Parties;

use App\Domain\Exceptions\InvalidTransition;
use App\Domain\PartyStatus;
use App\Models\Party;
use App\Models\PartyLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ReleaseHold
{
    /**
     * @throws InvalidTransition
     */
    public function handle(Party $party, User $actor): Party
    {
        return DB::transaction(function () use ($party, $actor): Party {
            $fresh = Party::query()->findOrFail($party->id);

            if (! $fresh->status->canBecome(PartyStatus::Quote)) {
                throw InvalidTransition::between($fresh->status, PartyStatus::Quote);
            }

            $fresh->occupancies()->delete();
            $fresh->update(['status' => PartyStatus::Quote, 'hold_until' => null]);

            PartyLog::record($fresh, $actor, 'released');

            return $fresh;
        });
    }
}
