<?php

declare(strict_types=1);

namespace App\Livewire\Finance;

use App\Actions\Installments\PayInstallment;
use App\Domain\Money;
use App\Models\Installment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Date;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

final class Index extends Component
{
    use WithPagination;

    private const array FILTERS = [
        'atrasadas' => ['label' => 'Atrasadas', 'empty' => 'Nenhuma parcela atrasada.'],
        'a-receber' => ['label' => 'A receber', 'empty' => 'Nada a receber. Os planos de parcelas são gerados na ficha de cada festa.'],
        'recebidas' => ['label' => 'Recebidas no mês', 'empty' => 'Nenhum pagamento registrado neste mês.'],
    ];

    #[Url(as: 'ver')]
    public string $filter = 'atrasadas';

    public function show(string $filter): void
    {
        $this->filter = $filter;
        $this->resetPage();
    }

    public function render(): View
    {
        $filter = array_key_exists($this->filter, self::FILTERS) ? $this->filter : 'atrasadas';
        $summary = [];

        foreach (self::FILTERS as $key => $texts) {
            $query = $this->installments($key);
            $count = $query->count();

            $summary[$key] = [
                'label' => $texts['label'],
                'total' => Money::format((int) $query->sum('amount_cents')),
                'count' => $count === 1 ? '1 parcela' : $count.' parcelas',
            ];
        }

        $installments = $this->installments($filter)->with('party.customer')->paginate(20);
        $rows = [];

        foreach ($installments as $installment) {
            $date = $filter === 'recebidas' ? $installment->paid_at ?? $installment->due_date : $installment->due_date;

            $rows[] = [
                'id' => $installment->id,
                'number' => $installment->number,
                'day' => $date->format('d'),
                'month' => $date->translatedFormat('M Y'),
                'title' => $installment->party->title,
                'customer' => $installment->party->customer->name,
                'status' => $installment->party->status,
                'amount' => Money::format($installment->amount_cents),
                'note' => $this->note($installment, $filter),
                'url' => route('parties.show', ['party' => $installment->party_id, 'aba' => 'installments']),
            ];
        }

        return view('livewire.finance.index', [
            'current' => $filter,
            'summary' => $summary,
            'installments' => $installments,
            'rows' => $rows,
            'emptyMessage' => self::FILTERS[$filter]['empty'],
            'dateLabel' => $filter === 'recebidas' ? 'Paga em' : 'Vence em',
        ]);
    }

    /**
     * Colunas de data são comparadas com objeto Carbon: como texto, o dia do limite some.
     *
     * @return Builder<Installment>
     */
    private function installments(string $filter): Builder
    {
        $today = CarbonImmutable::instance(Date::today());

        return match ($filter) {
            'recebidas' => Installment::query()
                ->where('paid_at', '>=', $today->startOfMonth())
                ->where('paid_at', '<', $today->startOfMonth()->addMonth())
                ->orderByDesc('paid_at')
                ->orderByDesc('id'),
            'a-receber' => Installment::query()->open()->where('due_date', '>=', $today)->orderBy('due_date')->orderBy('id'),
            default => Installment::query()->open()->where('due_date', '<', $today)->orderBy('due_date')->orderBy('id'),
        };
    }

    private function note(Installment $installment, string $filter): string
    {
        if ($filter === 'recebidas') {
            return sprintf(
                'Paga em %s, %s',
                $installment->paid_at?->format('d/m/Y'),
                PayInstallment::METHODS[$installment->payment_method] ?? $installment->payment_method,
            );
        }

        if (! $installment->isOverdue()) {
            return '';
        }

        $days = (int) $installment->due_date->diffInDays(Date::today());

        return $days === 1 ? '1 dia de atraso' : $days.' dias de atraso';
    }
}
