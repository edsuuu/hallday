<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Exceptions\PlanMismatch;
use DateTimeImmutable;

final class PaymentPlan
{
    /**
     * O sinal, quando há, é a primeira parcela; cada uma vence um mês depois da anterior.
     * Parcela de valor zero não existe: com menos centavos que parcelas, saem menos.
     *
     * @return list<array{number: int, due_date: string, amount_cents: int}>
     *
     * @throws PlanMismatch
     */
    public static function build(int $totalCents, int $downPaymentCents, int $installments, DateTimeImmutable $firstDueDate, int $firstNumber = 1): array
    {
        if ($downPaymentCents < 0 || $installments < 0) {
            throw new PlanMismatch('Sinal e número de parcelas não podem ser negativos.');
        }

        $remaining = $totalCents - $downPaymentCents;

        if ($remaining < 0) {
            throw new PlanMismatch(sprintf('O sinal passa do valor a dividir (%s).', Money::format($totalCents)));
        }

        if ($remaining > 0 && $installments === 0) {
            throw new PlanMismatch(sprintf('Faltam %s: informe ao menos uma parcela.', Money::format($remaining)));
        }

        $amounts = $downPaymentCents > 0 ? [$downPaymentCents] : [];

        if ($remaining > 0) {
            $amounts = [...$amounts, ...array_filter(Money::split($remaining, $installments))];
        }

        $plan = [];

        foreach ($amounts as $position => $amount) {
            $plan[] = [
                'number' => $firstNumber + $position,
                'due_date' => self::monthsAfter($firstDueDate, $position)->format('Y-m-d'),
                'amount_cents' => $amount,
            ];
        }

        return $plan;
    }

    /**
     * Parte sempre da data original: "+1 month" leva 31/01 para 03/03 e pula fevereiro.
     */
    private static function monthsAfter(DateTimeImmutable $date, int $months): DateTimeImmutable
    {
        $month = $date->setDate((int) $date->format('Y'), (int) $date->format('n') + $months, 1);

        return $month->setDate(
            (int) $month->format('Y'),
            (int) $month->format('n'),
            min((int) $date->format('j'), (int) $month->format('t')),
        );
    }
}
