<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

use DomainException;

final class StaleQuote extends DomainException
{
    public static function changedElsewhere(): self
    {
        return new self('Este orçamento mudou em outra aba. Recarregue antes de salvar.');
    }
}
