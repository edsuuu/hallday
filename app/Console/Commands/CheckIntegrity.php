<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Exceptions\InvalidPeriod;
use App\Domain\Money;
use App\Domain\PartyStatus;
use App\Domain\SlotRange;
use App\Models\Party;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

#[Signature('app:check-integrity')]
#[Description('Confere se reservas, valores, parcelas e contratos gravados estão coerentes')]
final class CheckIntegrity extends Command
{
    /**
     * Roda numa transação para não acusar uma reserva que está no meio da gravação.
     */
    public function handle(): int
    {
        $problems = DB::transaction(fn (): array => [
            ...$this->centsProblems(),
            ...$this->partyProblems(),
        ]);

        foreach ($problems as $problem) {
            $this->error($problem);
        }

        if ($problems !== []) {
            $this->line(sprintf('%d problema(s).', count($problems)));

            return self::FAILURE;
        }

        $this->info(sprintf('Tudo certo em %d festa(s).', Party::query()->count()));

        return self::SUCCESS;
    }

    /**
     * O SQLite guarda número com casas ou negativo numa coluna inteira sem sinal.
     *
     * @return list<string>
     */
    private function centsProblems(): array
    {
        $problems = [];

        foreach (Schema::getTableListing(schemaQualified: false) as $table) {
            foreach (Schema::getColumnListing($table) as $column) {
                if (! str_ends_with($column, '_cents')) {
                    continue;
                }

                $wrong = DB::scalar(sprintf("SELECT group_concat(id, ', ') FROM %s WHERE typeof(%s) <> 'integer' OR %s < 0", $table, $column, $column));

                if (is_string($wrong)) {
                    $problems[] = sprintf('%s: %s não é um inteiro positivo ou zero nas linhas %s.', $table, $column, $wrong);
                }
            }
        }

        return $problems;
    }

    /**
     * @return list<string>
     */
    private function partyProblems(): array
    {
        $problems = [];

        foreach (Party::with(['items', 'occupancies', 'installments', 'contract'])->lazyById(200) as $party) {
            foreach ([...$this->slotProblems($party), ...$this->moneyProblems($party)] as $problem) {
                $problems[] = sprintf('Festa #%d "%s": %s', $party->id, $party->title, $problem);
            }
        }

        return $problems;
    }

    /**
     * @return list<string>
     */
    private function slotProblems(Party $party): array
    {
        try {
            $slots = SlotRange::slots($party->starts_at, $party->ends_at);
        } catch (InvalidPeriod $invalidPeriod) {
            return [$invalidPeriod->getMessage()];
        }

        $expected = $party->status->occupiesSpace() ? $slots : [];
        $matched = 0;

        foreach ($party->occupancies as $occupancy) {
            if ($occupancy->space_id === $party->space_id && in_array($occupancy->slot, $expected, true)) {
                $matched++;
            }
        }

        $missing = count($expected) - $matched;
        $extra = $party->occupancies->count() - $matched;
        $problems = [];

        if ($missing > 0) {
            $problems[] = sprintf('faltam %d slot(s) de reserva.', $missing);
        }

        if ($extra > 0) {
            $problems[] = sprintf('sobram %d slot(s) de reserva.', $extra);
        }

        return $problems;
    }

    /**
     * @return list<string>
     */
    private function moneyProblems(Party $party): array
    {
        $problems = [];
        $total = $party->totalCents();
        $installments = 0;

        foreach ($party->installments as $installment) {
            if (is_null($installment->cancelled_at)) {
                $installments += $installment->amount_cents;
            }

            if (! is_null($installment->cancelled_at) && ! is_null($installment->paid_at)) {
                $problems[] = sprintf('parcela %d está paga e cancelada.', $installment->number);
            }
        }

        if ($total < 0) {
            $problems[] = sprintf('total negativo (%s).', Money::format($total));
        }

        if ($party->status === PartyStatus::Confirmed && $installments !== $total) {
            $problems[] = sprintf('parcelas somam %s e o total é %s.', Money::format($installments), Money::format($total));
        }

        if ($party->status->isEditable() && ! is_null($party->contract?->signed_at)) {
            $problems[] = 'contrato assinado em festa que não foi confirmada.';
        }

        return $problems;
    }
}
