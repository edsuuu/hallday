<?php

declare(strict_types=1);

namespace App\Livewire\Calendar;

use App\Domain\PartyStatus;
use App\Models\Party;
use App\Models\Space;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * @phpstan-type Entry array{id: int, title: string, space: string, status: PartyStatus, time: string, until: string, continued: bool, continues: bool, lane: int}
 * @phpstan-type Day array{date: string, number: int, weekday: string, inMonth: bool, isToday: bool, entries: list<Entry>}
 */
final class Month extends Component
{
    #[Url(as: 'mes')]
    public string $month = '';

    #[Url(as: 'espaco')]
    public string $space = '';

    public function previousMonth(): void
    {
        $this->month = $this->firstDay()->subMonth()->format('Y-m');
    }

    public function nextMonth(): void
    {
        $this->month = $this->firstDay()->addMonth()->format('Y-m');
    }

    public function currentMonth(): void
    {
        $this->month = '';
    }

    public function render(): View
    {
        $firstDay = $this->firstDay();
        $from = $firstDay->startOfWeek(CarbonImmutable::SUNDAY);
        $to = $firstDay->endOfMonth()->endOfWeek(CarbonImmutable::SATURDAY)->addDay()->startOfDay();

        $spaces = Space::query()->orderBy('name')->pluck('name', 'id');
        $spaceId = $spaces->has((int) $this->space) ? (int) $this->space : null;

        $parties = Party::query()
            ->overlapping($from, $to)
            ->where('status', '!=', PartyStatus::Cancelled)
            ->unless(is_null($spaceId), fn (Builder $query): Builder => $query->where('space_id', $spaceId))
            ->with('space')
            ->orderBy('starts_at')
            ->orderBy('id')
            ->get();

        $weeks = [];

        for ($week = $from; $week < $to; $week = $week->addWeek()) {
            $weeks[$week->format('Y-m-d')] = $this->days($week, $firstDay, $parties);
        }

        return view('livewire.calendar.month', [
            'title' => $firstDay->translatedFormat('F \d\e Y'),
            'monthNumber' => $firstDay->format('m'),
            'previous' => $firstDay->subMonth()->translatedFormat('F'),
            'next' => $firstDay->addMonth()->translatedFormat('F'),
            'count' => $parties->filter(fn (Party $party): bool => $party->starts_at < $firstDay->addMonth() && $party->ends_at > $firstDay)->count(),
            'spaces' => $spaces,
            'spaceName' => is_null($spaceId) ? null : $spaces[$spaceId],
            'weekdays' => ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'],
            'legend' => [
                [PartyStatus::Quote, 'não segura a data'],
                [PartyStatus::Held, 'segura a data, sem contrato'],
                [PartyStatus::Confirmed, 'contrato assinado'],
                [PartyStatus::Done, 'já aconteceu'],
            ],
            'weeks' => $weeks,
            'lanes' => array_map(fn (array $days): int => max([1, ...array_column(array_merge(...array_column($days, 'entries')), 'lane')]), $weeks),
            'agenda' => $this->agenda($weeks),
        ]);
    }

    private function firstDay(): CarbonImmutable
    {
        if (preg_match('/^2\d{3}-(0[1-9]|1[0-2])$/D', $this->month) !== 1) {
            return CarbonImmutable::today()->startOfMonth();
        }

        return CarbonImmutable::parse($this->month.'-01');
    }

    /**
     * @param  Collection<int, Party>  $parties
     * @return list<Day>
     */
    private function days(CarbonImmutable $week, CarbonImmutable $firstDay, Collection $parties): array
    {
        $lanes = $this->lanes($week, $parties);
        $days = [];

        for ($day = $week; $day < $week->addWeek(); $day = $day->addDay()) {
            $days[] = [
                'date' => $day->format('Y-m-d'),
                'number' => $day->day,
                'weekday' => Str::before($day->translatedFormat('l'), '-'),
                'inMonth' => $day->month === $firstDay->month,
                'isToday' => $day->isToday(),
                'entries' => $this->entriesOn($day, $parties, $lanes),
            ];
        }

        return $days;
    }

    /**
     * Linha de cada festa dentro da semana, a partir de 1: a mesma em todos os
     * dias, para a continuação encostar no dia anterior.
     *
     * @param  Collection<int, Party>  $parties
     * @return array<int, int>
     */
    private function lanes(CarbonImmutable $week, Collection $parties): array
    {
        $lanes = [];
        $freeFrom = [];

        foreach ($parties as $party) {
            if ($party->starts_at >= $week->addWeek() || $party->ends_at <= $week) {
                continue;
            }

            $lane = 1;

            while (isset($freeFrom[$lane]) && $freeFrom[$lane] > $party->starts_at->max($week)->startOfDay()) {
                $lane++;
            }

            $freeFrom[$lane] = $party->ends_at->subSecond()->addDay()->startOfDay();
            $lanes[$party->id] = $lane;
        }

        return $lanes;
    }

    /**
     * Uma festa aparece em cada dia que toca. Quem termina à meia-noite em ponto
     * não entra no dia seguinte.
     *
     * @param  Collection<int, Party>  $parties
     * @param  array<int, int>  $lanes
     * @return list<Entry>
     */
    private function entriesOn(CarbonImmutable $day, Collection $parties, array $lanes): array
    {
        $nextDay = $day->addDay();
        $entries = [];

        foreach ($parties as $party) {
            if ($party->starts_at >= $nextDay || $party->ends_at <= $day) {
                continue;
            }

            $continued = $party->starts_at < $day;
            $continues = $party->ends_at > $nextDay;

            $entries[] = [
                'id' => $party->id,
                'title' => $party->title,
                'space' => $party->space->name,
                'status' => $party->status,
                'time' => match (true) {
                    ! $continued => $party->starts_at->format('H:i'),
                    $party->ends_at < $nextDay => 'continua, até '.$party->ends_at->format('H:i'),
                    default => 'continua o dia todo',
                },
                'until' => match (true) {
                    $continued => '',
                    $continues => 'até '.$party->ends_at->translatedFormat('D H:i'),
                    default => 'às '.$party->ends_at->format('H:i'),
                },
                'continued' => $continued,
                'continues' => $continues,
                'lane' => $lanes[$party->id],
            ];
        }

        return $entries;
    }

    /**
     * O mês em lista, para tela estreita: dias com festa e hoje, um a um; dias
     * livres seguidos viram uma linha só.
     *
     * @param  array<string, list<Day>>  $weeks
     * @return list<array{free: string, day: Day|null}>
     */
    private function agenda(array $weeks): array
    {
        $agenda = [];
        $free = [];

        foreach (array_merge(...array_values($weeks)) as $day) {
            if (! $day['inMonth']) {
                continue;
            }

            if ($day['entries'] === [] && ! $day['isToday']) {
                $free[] = $day['number'];

                continue;
            }

            if ($free !== []) {
                $agenda[] = ['free' => $this->freeDays($free), 'day' => null];
                $free = [];
            }

            $agenda[] = ['free' => '', 'day' => $day];
        }

        if ($free !== []) {
            $agenda[] = ['free' => $this->freeDays($free), 'day' => null];
        }

        return $agenda;
    }

    /**
     * @param  non-empty-list<int>  $days
     */
    private function freeDays(array $days): string
    {
        return match (count($days)) {
            1 => (string) $days[0],
            2 => $days[0].' e '.$days[1],
            default => $days[0].' a '.$days[count($days) - 1],
        };
    }
}
