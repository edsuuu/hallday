<?php

declare(strict_types=1);

namespace App\Actions\Parties;

use App\Domain\Exceptions\InvalidTransition;
use App\Domain\PartyStatus;
use App\Models\Party;
use App\Models\PartyLog;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class CancelParty
{
    /**
     * Parcela paga fica como está; só a que está em aberto é cancelada.
     *
     * @throws InvalidTransition
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function handle(Party $party, User $actor, string $reason): Party
    {
        $reason = mb_trim($reason);

        Validator::make(
            ['reason' => $reason],
            ['reason' => ['required', 'max:500']],
            attributes: ['reason' => 'motivo'],
        )->validate();

        return DB::transaction(function () use ($party, $actor, $reason): Party {
            $fresh = Party::query()->findOrFail($party->id);

            if (! $fresh->status->canBecome(PartyStatus::Cancelled)) {
                throw InvalidTransition::between($fresh->status, PartyStatus::Cancelled);
            }

            if ($fresh->status === PartyStatus::Confirmed) {
                Gate::forUser($actor)->authorize('cancel-confirmed');
            }

            $now = Date::now();

            $fresh->occupancies()->delete();
            $fresh->installments()->whereNull('paid_at')->whereNull('cancelled_at')->update(['cancelled_at' => $now]);
            $fresh->update([
                'status' => PartyStatus::Cancelled,
                'cancelled_at' => $now,
                'cancel_reason' => $reason,
                'hold_until' => null,
            ]);

            PartyLog::record($fresh, $actor, 'cancelled', ['reason' => $reason]);

            return $fresh;
        });
    }
}
