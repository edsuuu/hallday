<?php

declare(strict_types=1);

namespace App\Livewire\Dashboard;

use App\Domain\Money;
use App\Domain\PartyStatus;
use App\Models\Installment;
use App\Models\Party;
use App\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;
use Livewire\Component;

/**
 * ponytail: as listas não paginam; num salão cada uma tem poucas linhas.
 */
final class Today extends Component
{
    public function render(): View
    {
        $today = CarbonImmutable::today();
        $week = $today->addDays(7);

        return view('livewire.dashboard.today', [
            'day' => $today->format('d'),
            'date' => $today->translatedFormat('l, j \d\e F \d\e Y'),
            'parties' => $this->parties($today, $week),
            'overdueInstallments' => $this->installments(Installment::query()->open()->where('due_date', '<', $today)),
            'dueInstallments' => $this->installments(Installment::query()->open()->where('due_date', '>=', $today)->where('due_date', '<=', $week)),
            'expiredHolds' => $this->expiredHolds($today),
            'overdueTasks' => $this->overdueTasks($today),
        ]);
    }

    /**
     * Desde a meia-noite de hoje, para a festa que virou a noite não sumir.
     *
     * @return list<array{id: int, title: string, detail: string, day: string, month: string, when: string, ongoing: bool, status: PartyStatus, url: string}>
     */
    private function parties(CarbonImmutable $today, CarbonImmutable $week): array
    {
        $now = CarbonImmutable::now();
        $rows = [];

        $parties = Party::query()
            ->overlapping($today, $week->addDay())
            ->whereIn('status', [PartyStatus::Held, PartyStatus::Confirmed, PartyStatus::Done])
            ->with(['customer', 'space'])
            ->orderBy('starts_at')
            ->orderBy('id')
            ->get();

        foreach ($parties as $party) {
            $ongoing = $party->starts_at->lessThanOrEqualTo($now) && $party->ends_at->greaterThan($now);

            $rows[] = [
                'id' => $party->id,
                'title' => $party->title,
                'detail' => $party->space->name.', '.$party->customer->name,
                'day' => $party->starts_at->format('d'),
                'month' => $party->starts_at->translatedFormat('M'),
                'when' => sprintf(
                    '%s às %s',
                    $party->starts_at->translatedFormat('D H:i'),
                    $party->ends_at->isSameDay($party->starts_at) ? $party->ends_at->format('H:i') : $party->ends_at->translatedFormat('D H:i'),
                ),
                'ongoing' => $ongoing,
                'status' => $party->status,
                'url' => route('parties.show', $party->id),
            ];
        }

        return $rows;
    }

    /**
     * @param  Builder<Installment>  $query
     * @return list<array{id: int, title: string, detail: string, amount: string, url: string}>
     */
    private function installments(Builder $query): array
    {
        $rows = [];

        foreach ($query->with('party.customer')->orderBy('due_date')->orderBy('id')->get() as $installment) {
            $rows[] = [
                'id' => $installment->id,
                'title' => $installment->party->title,
                'detail' => sprintf(
                    '%s, parcela %d, %s %s',
                    $installment->party->customer->name,
                    $installment->number,
                    $installment->isOverdue() ? 'venceu' : 'vence',
                    $installment->due_date->format('d/m'),
                ),
                'amount' => Money::format($installment->amount_cents),
                'url' => route('parties.show', ['party' => $installment->party_id, 'aba' => 'installments']),
            ];
        }

        return $rows;
    }

    /**
     * A pré-reserva vale até o fim do dia marcado.
     *
     * @return list<array{id: int, title: string, detail: string, url: string}>
     */
    private function expiredHolds(CarbonImmutable $today): array
    {
        $rows = [];

        foreach (Party::query()->where('status', PartyStatus::Held)->where('hold_until', '<', $today)->with('customer')->orderBy('hold_until')->get() as $party) {
            $rows[] = [
                'id' => $party->id,
                'title' => $party->title,
                'detail' => sprintf('%s, venceu em %s', $party->customer->name, $party->hold_until?->format('d/m')),
                'url' => route('parties.show', $party->id),
            ];
        }

        return $rows;
    }

    /**
     * @return list<array{id: int, title: string, detail: string, url: string}>
     */
    private function overdueTasks(CarbonImmutable $today): array
    {
        $rows = [];

        foreach (Task::query()->pending()->where('due_date', '<', $today)->with('party')->orderBy('due_date')->orderBy('id')->get() as $task) {
            $rows[] = [
                'id' => $task->id,
                'title' => $task->title,
                'detail' => sprintf('%s, era para %s', $task->party->title, $task->due_date->format('d/m')),
                'url' => route('parties.show', ['party' => $task->party_id, 'aba' => 'tasks']),
            ];
        }

        return $rows;
    }
}
