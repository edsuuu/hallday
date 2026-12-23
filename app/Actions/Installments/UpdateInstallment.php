<?php

declare(strict_types=1);

namespace App\Actions\Installments;

use App\Domain\Exceptions\InvalidTransition;
use App\Models\Installment;
use App\Models\PartyLog;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class UpdateInstallment
{
    /**
     * A soma pode deixar de bater com o total: a ficha avisa e o contrato recusa.
     *
     * @throws InvalidTransition
     * @throws ValidationException
     */
    public function handle(Installment $installment, User $actor, DateTimeInterface $dueDate, int $amountCents): Installment
    {
        Validator::make(
            ['amount_cents' => $amountCents],
            ['amount_cents' => ['integer', 'between:1,99999999999']],
            attributes: ['amount_cents' => 'valor'],
        )->validate();

        return DB::transaction(function () use ($installment, $actor, $dueDate, $amountCents): Installment {
            $fresh = Installment::with('party')->find($installment->id)
                ?? throw new InvalidTransition('Esta parcela não existe mais: o plano foi gerado de novo.');

            if (! $fresh->party->status->isEditable()) {
                throw new InvalidTransition(sprintf('A festa está em "%s": parcelas não mudam mais.', $fresh->party->status->label()));
            }

            if (! is_null($fresh->paid_at) || ! is_null($fresh->cancelled_at)) {
                throw new InvalidTransition('Só parcela em aberto pode ser editada.');
            }

            $fresh->update(['due_date' => $dueDate, 'amount_cents' => $amountCents]);

            PartyLog::record($fresh->party, $actor, 'installment_updated', ['number' => $fresh->number, 'amount_cents' => $amountCents]);

            return $fresh;
        });
    }
}
