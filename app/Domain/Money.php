<?php

declare(strict_types=1);

namespace App\Domain;

use InvalidArgumentException;

final class Money
{
    /**
     * @throws InvalidArgumentException
     */
    public static function parse(string $input): int
    {
        if (preg_match('/^(\d{1,3}(?:\.\d{3})+|\d+)(?:,(\d{1,2}))?$/D', mb_trim($input), $matches) !== 1) {
            throw new InvalidArgumentException('Valor inválido. Use o formato 1.234,56.');
        }

        $reais = str_replace('.', '', $matches[1]);

        if (mb_strlen(mb_ltrim($reais, '0')) > 9) {
            throw new InvalidArgumentException('Valor alto demais.');
        }

        return (int) $reais * 100 + (int) mb_str_pad($matches[2] ?? '', 2, '0');
    }

    public static function format(int $cents): string
    {
        $absolute = abs($cents);
        $reais = preg_replace('/\B(?=(\d{3})+$)/', '.', (string) intdiv($absolute, 100));

        return sprintf('%sR$ %s,%02d', $cents < 0 ? '-' : '', $reais, $absolute % 100);
    }

    /**
     * @return list<int>
     *
     * @throws InvalidArgumentException
     */
    public static function split(int $cents, int $parts): array
    {
        if ($cents < 0 || $parts < 1) {
            throw new InvalidArgumentException('Só se divide valor não negativo em uma parte ou mais.');
        }

        $base = intdiv($cents, $parts);
        $remainder = $cents % $parts;
        $amounts = [];

        for ($index = 0; $index < $parts; $index++) {
            $amounts[] = $index < $remainder ? $base + 1 : $base;
        }

        return $amounts;
    }
}
