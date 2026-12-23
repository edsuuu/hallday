<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Domain\Money;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

trait ParsesMoney
{
    /**
     * @throws ValidationException
     */
    private function cents(string $input, string $field): int
    {
        try {
            return Money::parse($input);
        } catch (InvalidArgumentException $invalidArgumentException) {
            throw ValidationException::withMessages([$field => $invalidArgumentException->getMessage()]);
        }
    }

    /**
     * Valor como a pessoa digita no campo, sem o "R$".
     */
    private function moneyInput(int $cents): string
    {
        return mb_substr(Money::format($cents), 3);
    }
}
