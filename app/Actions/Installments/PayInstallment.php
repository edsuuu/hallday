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
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class PayInstallment
{
    public const array METHODS = [
        'pix' => 'Pix',
        'cash' => 'Dinheiro',
        'credit_card' => 'Cartão de crédito',
        'debit_card' => 'Cartão de débito',
        'transfer' => 'Transferência',
        'bank_slip' => 'Boleto',
        'check' => 'Cheque',
    ];

    /**
     * O UPDATE só acerta parcela em aberto: clique duplo e aba velha afetam zero linhas.
     *
     * @throws InvalidTransition
     * @throws ValidationException
     */
    public function handle(Installment $installment, User $actor, DateTimeInterface $paidAt, string $method): Installment
    {
        Validator::make(
            ['paid_at' => $paidAt, 'method' => $method],
            ['paid_at' => ['before_or_equal:now'], 'method' => ['required', Rule::in(array_keys(self::METHODS))]],
            attributes: ['paid_at' => 'data do pagamento', 'method' => 'forma de pagamento'],
        )->validate();

        return DB::transaction(function () use ($installment, $actor, $paidAt, $method): Installment {
            $changed = Installment::query()->whereKey($installment->id)->open()->update([
                'paid_at' => $paidAt,
                'payment_method' => $method,
                'paid_by' => $actor->id,
            ]);

            if ($changed !== 1) {
                throw new InvalidTransition('Parcela já paga ou cancelada, ou o plano foi gerado de novo. Nada foi registrado.');
            }

            $fresh = Installment::with('party')->findOrFail($installment->id);

            PartyLog::record($fresh->party, $actor, 'installment_paid', ['number' => $fresh->number, 'amount_cents' => $fresh->amount_cents]);

            return $fresh;
        });
    }
}
