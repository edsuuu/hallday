<?php

declare(strict_types=1);

namespace App\Actions\Installments;

use App\Domain\Exceptions\InvalidTransition;
use App\Domain\Exceptions\PlanMismatch;
use App\Domain\Money;
use App\Domain\PaymentPlan;
use App\Models\Party;
use App\Models\PartyLog;
use App\Models\User;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class GeneratePlan
{
    public const int MAX_INSTALLMENTS = 60;

    /**
     * Parcela paga fica como está; as em aberto são apagadas e o que falta é redividido.
     *
     * @throws InvalidTransition
     * @throws PlanMismatch
     * @throws ValidationException
     */
    public function handle(Party $party, User $actor, int $downPaymentCents, int $installments, DateTimeInterface $firstDueDate): void
    {
        Validator::make(
            ['down_payment_cents' => $downPaymentCents, 'installments' => $installments],
            ['down_payment_cents' => ['integer', 'min:0'], 'installments' => ['integer', 'between:0,'.self::MAX_INSTALLMENTS]],
            attributes: ['down_payment_cents' => 'sinal', 'installments' => 'número de parcelas'],
        )->validate();

        DB::transaction(function () use ($party, $actor, $downPaymentCents, $installments, $firstDueDate): void {
            $fresh = Party::with(['items', 'installments'])->findOrFail($party->id);

            if (! $fresh->status->isEditable()) {
                throw new InvalidTransition(sprintf('A festa está em "%s": o plano de parcelas não muda mais.', $fresh->status->label()));
            }

            $total = $fresh->totalCents();
            $paid = 0;
            $lastNumber = 0;

            // As em aberto saem; a numeração segue depois da maior que fica.
            foreach ($fresh->installments as $installment) {
                if (is_null($installment->paid_at) && is_null($installment->cancelled_at)) {
                    continue;
                }

                $lastNumber = max($lastNumber, $installment->number);

                if (! is_null($installment->paid_at)) {
                    $paid += $installment->amount_cents;
                }
            }

            if ($paid > $total) {
                throw new PlanMismatch(sprintf('Já foi pago %s, mais que o total de %s. Nada mudou.', Money::format($paid), Money::format($total)));
            }

            $fresh->installments()->open()->delete();

            $plan = PaymentPlan::build($total - $paid, $downPaymentCents, $installments, DateTimeImmutable::createFromInterface($firstDueDate), $lastNumber + 1);

            foreach ($plan as $installment) {
                $fresh->installments()->create($installment);
            }

            PartyLog::record($fresh, $actor, 'plan_generated', ['total_cents' => $total, 'installments' => count($plan)]);
        });
    }
}
