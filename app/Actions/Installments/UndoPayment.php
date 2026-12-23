<?php

declare(strict_types=1);

namespace App\Actions\Installments;

use App\Domain\Exceptions\InvalidTransition;
use App\Domain\PartyStatus;
use App\Models\Installment;
use App\Models\PartyLog;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class UndoPayment
{
    /**
     * Em festa cancelada a parcela volta cancelada, como o cancelamento a teria deixado.
     *
     * @throws AuthorizationException
     * @throws InvalidTransition
     */
    public function handle(Installment $installment, User $actor): Installment
    {
        Gate::forUser($actor)->authorize('undo-payment');

        return DB::transaction(function () use ($installment, $actor): Installment {
            $fresh = Installment::with('party')->find($installment->id);

            if (is_null($fresh?->paid_at)) {
                throw new InvalidTransition('A parcela não está paga.');
            }

            $fresh->update([
                'paid_at' => null,
                'payment_method' => null,
                'paid_by' => null,
                'cancelled_at' => $fresh->party->status === PartyStatus::Cancelled ? Date::now() : null,
            ]);

            PartyLog::record($fresh->party, $actor, 'payment_undone', ['number' => $fresh->number, 'amount_cents' => $fresh->amount_cents]);

            return $fresh;
        });
    }
}
