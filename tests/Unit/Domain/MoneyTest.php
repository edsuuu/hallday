<?php

declare(strict_types=1);

use App\Domain\Money;

test('aceita o formato brasileiro', function (string $input, int $cents): void {
    expect(Money::parse($input))->toBe($cents);
})->with([
    ['1.234,56', 123456],
    ['1234,5', 123450],
    ['1234', 123400],
    ['0,05', 5],
    ['0', 0],
    [' 89,90 ', 8990],
    ['999.999.999,99', 99999999999],
]);

test('recusa o resto', function (string $input): void {
    expect(fn (): int => Money::parse($input))->toThrow(InvalidArgumentException::class);
})->with(['1,234.56', '12,345', '-5', 'abc', '', ' ', '1.23', '12.34,5', '1,', ',50', "10\n20", '1e3', 'R$ 10', '1000000000', '99999999999999999999']);

test('formata centavos', function (int $cents, string $text): void {
    expect(Money::format($cents))->toBe($text);
})->with([
    [0, 'R$ 0,00'],
    [5, 'R$ 0,05'],
    [123456, 'R$ 1.234,56'],
    [1323799, 'R$ 13.237,99'],
    [100000000, 'R$ 1.000.000,00'],
    [-15000, '-R$ 150,00'],
]);

test('divide com o resto nas primeiras partes', function (): void {
    expect(Money::split(900000, 7))->toBe([128572, 128572, 128572, 128571, 128571, 128571, 128571])
        ->and(Money::split(2, 3))->toBe([1, 1, 0])
        ->and(Money::split(0, 2))->toBe([0, 0]);
});

test('não divide em zero partes nem valor negativo', function (int $cents, int $parts): void {
    expect(fn (): array => Money::split($cents, $parts))->toThrow(InvalidArgumentException::class);
})->with([[100, 0], [-1, 2]]);
