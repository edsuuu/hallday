<?php

declare(strict_types=1);

namespace App\Livewire\Calendar;

use App\Domain\Money;
use App\Domain\PartyStatus;
use App\Models\Party;
use Carbon\CarbonImmutable;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * A página direita do Calendário: a ficha do dia tocado, só para leitura.
 */
final class Day extends Component
{
    #[Locked]
    public string $day = '';

    /**
     * O dia aberto no Calendário. Data que não existe conta como nenhuma.
     */
    public static function chosen(): string
    {
        $day = request()->query('dia');

        if (! is_string($day) || preg_match('/^(2\d{3})-(\d{2})-(\d{2})$/D', $day, $parts) !== 1) {
            return '';
        }

        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]) ? $day : '';
    }

    public function mount(): void
    {
        $this->day = self::chosen();
    }

    public function render(): View
    {
        $date = $this->day === '' ? CarbonImmutable::today() : CarbonImmutable::parse($this->day);

        return view('livewire.calendar.day', [
            'number' => $date->day,
            'weekday' => $date->translatedFormat('l'),
            'month' => $date->translatedFormat('F \d\e Y'),
            'monthUrl' => route('calendar', ['mes' => $date->format('Y-m')]),
            'isToday' => $date->isToday(),
            'isChosen' => $this->day !== '',
            'parties' => $this->parties($date),
        ]);
    }

    /**
     * @return list<array{id: int, title: string, customer: string, space: string, time: string, status: PartyStatus, facts: array<string, string>, url: string}>
     */
    private function parties(CarbonImmutable $date): array
    {
        $parties = Party::query()
            ->overlapping($date, $date->addDay())
            ->where('status', '!=', PartyStatus::Cancelled)
            ->with(['customer', 'space', 'items', 'contract', 'installments'])
            ->orderBy('starts_at')
            ->orderBy('id')
            ->get();

        $rows = [];

        foreach ($parties as $party) {
            $installments = $party->installments->whereNull('cancelled_at');

            $rows[] = [
                'id' => $party->id,
                'title' => $party->title,
                'customer' => $party->customer->name,
                'space' => $party->space->name,
                'time' => $party->starts_at->isSameDay($date) && $party->ends_at->isSameDay($date)
                    ? sprintf('%s às %s', $party->starts_at->format('H:i'), $party->ends_at->format('H:i'))
                    : sprintf('%s até %s', $party->starts_at->translatedFormat('D j, H:i'), $party->ends_at->translatedFormat('D j, H:i')),
                'status' => $party->status,
                'facts' => [
                    'Convidados' => (string) $party->guests,
                    'Total' => Money::format($party->totalCents()),
                    'Contrato' => match (true) {
                        is_null($party->contract) => 'não gerado',
                        is_null($party->contract->signed_at) => 'sem assinatura',
                        default => 'assinado em '.$party->contract->signed_at->format('d/m/Y'),
                    },
                    'Parcelas' => $installments->isEmpty()
                        ? 'sem plano'
                        : sprintf('%d de %d pagas', $installments->whereNotNull('paid_at')->count(), $installments->count()),
                ],
                'url' => route('parties.show', $party->id),
            ];
        }

        return $rows;
    }
}
