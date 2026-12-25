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
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * @phpstan-type Entry array{id: int, title: string, space: string, status: PartyStatus, time: string, until: string, continued: bool, continues: bool, lane: int}
 * @phpstan-type MonthDay array{date: string, number: int, weekday: string, inMonth: bool, isToday: bool, isSelected: bool, isTabStop: bool, label: string, url: string, more: int, entries: list<Entry>}
 */
final class Month extends Component
{
    private const int LANES = 3;

    #[Locked]
    public ?int $partyId = null;

    #[Locked]
    public bool $isMain = false;

    #[Locked]
    public string $day = '';

    #[Url(as: 'mes')]
    public string $month = '';

    #[Url(as: 'espaco')]
    public string $space = '';

    /**
     * O livro abre no mês do dia ou da festa que está na página direita.
     */
    public function mount(): void
    {
        $selected = $this->selectedDay();

        if ($this->month === '' && ! is_null($selected) && ! $selected->isSameMonth(CarbonImmutable::today())) {
            $this->month = $selected->format('Y-m');
        }
    }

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

    #[On('party-updated')]
    public function render(): View
    {
        $firstDay = $this->firstDay();
        $selected = $this->selectedDay();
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
            $weeks[$week->format('Y-m-d')] = $this->days($week, $firstDay, $parties, $selected, $spaceId);
        }

        return view('livewire.calendar.month', [
            'title' => $firstDay->translatedFormat('F \d\e Y'),
            'previous' => $firstDay->subMonth()->translatedFormat('F'),
            'next' => $firstDay->addMonth()->translatedFormat('F'),
            'count' => $parties->filter(fn (Party $party): bool => $party->starts_at < $firstDay->addMonth() && $party->ends_at > $firstDay)->count(),
            'spaces' => $spaces,
            'spaceName' => is_null($spaceId) ? null : $spaces[$spaceId],
            'weekdays' => ['Domingo' => 'dom', 'Segunda' => 'seg', 'Terça' => 'ter', 'Quarta' => 'qua', 'Quinta' => 'qui', 'Sexta' => 'sex', 'Sábado' => 'sáb'],
            'legend' => [
                [PartyStatus::Quote, 'não segura a data'],
                [PartyStatus::Held, 'segura a data, sem contrato'],
                [PartyStatus::Confirmed, 'contrato assinado'],
                [PartyStatus::Done, 'já aconteceu'],
            ],
            'weeks' => $weeks,
            'maxLanes' => self::LANES,
            'agenda' => $this->agenda($weeks),
        ]);
    }

    private function selectedDay(): ?CarbonImmutable
    {
        if (! is_null($this->partyId)) {
            return Party::query()->find($this->partyId)?->starts_at->startOfDay();
        }

        return $this->day === '' ? null : CarbonImmutable::parse($this->day);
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
     * @return list<MonthDay>
     */
    private function days(CarbonImmutable $week, CarbonImmutable $firstDay, Collection $parties, ?CarbonImmutable $selected, ?int $spaceId): array
    {
        $lanes = $this->lanes($week, $parties);
        $days = [];

        // O Tab para uma vez só no mês: no dia aberto, em hoje ou no primeiro dia. As setas andam pelos outros.
        $tabStop = collect([$selected, CarbonImmutable::today()])->first(fn (?CarbonImmutable $day): bool => $day?->isSameMonth($firstDay) === true) ?? $firstDay;

        for ($day = $week; $day < $week->addWeek(); $day = $day->addDay()) {
            $entries = $this->entriesOn($day, $parties, $lanes);

            $days[] = [
                'date' => $day->format('Y-m-d'),
                'number' => $day->day,
                'weekday' => Str::before($day->translatedFormat('l'), '-'),
                'inMonth' => $day->month === $firstDay->month,
                'isToday' => $day->isToday(),
                'isSelected' => ! is_null($selected) && $day->isSameDay($selected),
                'isTabStop' => $day->isSameDay($tabStop),
                'label' => $day->translatedFormat('j \d\e F, l').', '.match (count($entries)) {
                    0 => 'sem festas',
                    1 => '1 festa',
                    default => count($entries).' festas',
                },
                'url' => route('calendar', array_filter(['dia' => $day->format('Y-m-d'), 'espaco' => $spaceId])),
                'more' => count(array_filter($entries, fn (array $entry): bool => $entry['lane'] > self::LANES)),
                'entries' => $entries,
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
     * @param  array<string, list<MonthDay>>  $weeks
     * @return list<array{free: string, day: MonthDay|null}>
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
