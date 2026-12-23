<?php

declare(strict_types=1);

use App\Domain\Exceptions\PlanMismatch;
use App\Domain\PaymentPlan;

/**
 * @return list<array{number: int, due_date: string, amount_cents: int}>
 */
function plan(int $total, int $downPayment, int $installments, string $firstDueDate = '2027-01-10', int $firstNumber = 1): array
{
    return PaymentPlan::build($total, $downPayment, $installments, new DateTimeImmutable($firstDueDate), $firstNumber);
}

test('R$ 10.000,00 com sinal de R$ 1.000,00 e 7 parcelas', function (): void {
    expect(array_column(plan(1000000, 100000, 7), 'amount_cents'))
        ->toBe([100000, 128572, 128572, 128572, 128571, 128571, 128571, 128571]);
});

test('de 1 a 2000 centavos em 1 a 12 parcelas, a soma é o total e a diferença é de no máximo 1 centavo', function (): void {
    $wrong = [];

    for ($total = 1; $total <= 2000; $total++) {
        for ($installments = 1; $installments <= 12; $installments++) {
            $amounts = array_column(plan($total, 0, $installments), 'amount_cents');

            // Menos centavos que parcelas: sai uma de 1 centavo por centavo, nunca parcela zerada.
            if ($amounts === [] || array_sum($amounts) !== $total || max($amounts) - min($amounts) > 1 || min($amounts) < 1 || count($amounts) !== min($total, $installments)) {
                $wrong[] = sprintf('%d em %d', $total, $installments);
            }
        }
    }

    expect($wrong)->toBe([]);
});

test('vencimentos mensais partem da data original e não pulam mês', function (string $first, array $expected): void {
    expect(array_column(plan(40000, 0, 4, $first), 'due_date'))->toBe($expected);
})->with([
    'dia 31' => ['2027-01-31', ['2027-01-31', '2027-02-28', '2027-03-31', '2027-04-30']],
    'ano bissexto' => ['2028-01-31', ['2028-01-31', '2028-02-29', '2028-03-31', '2028-04-30']],
    'virada do ano' => ['2027-11-30', ['2027-11-30', '2027-12-30', '2028-01-30', '2028-02-29']],
]);

test('o sinal vence no primeiro vencimento e a primeira mensal um mês depois', function (): void {
    expect(plan(30000, 10000, 2, '2027-01-31'))->toBe([
        ['number' => 1, 'due_date' => '2027-01-31', 'amount_cents' => 10000],
        ['number' => 2, 'due_date' => '2027-02-28', 'amount_cents' => 10000],
        ['number' => 3, 'due_date' => '2027-03-31', 'amount_cents' => 10000],
    ]);
});

test('a numeração começa onde pedirem', function (): void {
    expect(array_column(plan(300, 100, 2, firstNumber: 4), 'number'))->toBe([4, 5, 6]);
});

test('sinal igual ao total não deixa parcela zerada, e total zero não tem parcela', function (): void {
    expect(array_column(plan(5000, 5000, 7), 'amount_cents'))->toBe([5000])
        ->and(plan(5000, 5000, 0))->toHaveCount(1)
        ->and(plan(0, 0, 3))->toBe([]);
});

test('plano que não fecha é recusado', function (int $total, int $downPayment, int $installments): void {
    expect(fn (): array => plan($total, $downPayment, $installments))->toThrow(PlanMismatch::class);
})->with([
    'sinal maior que o total' => [10000, 10001, 3],
    'sem parcela e sinal menor que o total' => [10000, 5000, 0],
    'sinal negativo' => [10000, -1, 3],
    'parcelas negativas' => [10000, 10000, -1],
    'total negativo' => [-1, 0, 1],
]);
