<div class="month">
    <div class="flex items-center justify-between gap-3">
        <x-app-logo :href="route('today')" class="min-h-10" wire:navigate />

        <a href="{{ route('parties.create') }}" wire:navigate class="btn btn-primary">Novo orçamento</a>
    </div>

    <header class="mt-4 flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
        <div aria-live="polite">
            <{{ $isMain ? 'h1' : 'h2' }} class="page-title first-letter:uppercase">{{ $title }}</{{ $isMain ? 'h1' : 'h2' }}>
            <p class="mt-1.5 text-sm text-ink-2">
                @if ($count === 0)
                    Nenhuma festa em {{ $title }}@if (! is_null($spaceName)), {{ $spaceName }}@endif.
                @else
                    {{ $count }} {{ $count === 1 ? 'festa' : 'festas' }} no mês{{ is_null($spaceName) ? '' : ', '.$spaceName }}.
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-end gap-2">
            <div class="w-44 pointer-coarse:w-52">
                <x-forms.select wire:model.live="space" aria-label="Espaço no calendário">
                    <option value="">Todos os espaços</option>
                    @foreach ($spaces as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </x-forms.select>
            </div>

            <div role="group" aria-label="Mudar de mês" class="flex gap-1">
                <x-forms.button variant="outline" class="month-step" wire:click="previousMonth">
                    <x-icon name="chevron-left" class="size-4" />
                    <span class="sr-only">Mês anterior: {{ $previous }}</span>
                </x-forms.button>
                <x-forms.button variant="outline" wire:click="currentMonth">Hoje</x-forms.button>
                <x-forms.button variant="outline" class="month-step" wire:click="nextMonth">
                    <x-icon name="chevron-right" class="size-4" />
                    <span class="sr-only">Próximo mês: {{ $next }}</span>
                </x-forms.button>
            </div>
        </div>
    </header>

    <div class="mt-4" wire:loading.class="opacity-60">
        <div class="leaf" wire:key="month-{{ $title }}">
            <table class="month-table" role="table">
                <caption class="sr-only">Festas de {{ $title }}</caption>
                <thead role="rowgroup">
                    <tr role="row">
                        @foreach ($weekdays as $weekday => $short)
                            <th scope="col" role="columnheader" @class(['is-sunday' => $loop->first])><abbr title="{{ $weekday }}">{{ $short }}</abbr></th>
                        @endforeach
                    </tr>
                </thead>
                <tbody role="rowgroup">
                    @foreach ($weeks as $week => $days)
                        <tr role="row" class="month-week" wire:key="week-{{ $week }}">
                            @foreach ($days as $day)
                                <td
                                    role="cell"
                                    data-date="{{ $day['date'] }}"
                                    @class(['month-day', 'is-outside' => ! $day['inMonth'], 'is-today' => $day['isToday'], 'is-selected' => $day['isSelected'], 'is-sunday' => $loop->first && $day['inMonth']])
                                >
                                    <a
                                        href="{{ $day['url'] }}"
                                        wire:navigate
                                        aria-label="{{ $day['label'] }}"
                                        @if ($day['isSelected']) aria-current="true" @endif
                                        @if (! $day['isTabStop']) tabindex="-1" @endif
                                        class="day-link"
                                    ><time datetime="{{ $day['date'] }}" @if ($day['isToday']) aria-current="date" @endif class="day-number">{{ $day['number'] }}</time></a>

                                    @if ($day['entries'] !== [])
                                        <ul role="list">
                                            @foreach ($day['entries'] as $entry)
                                                @if ($entry['lane'] <= $maxLanes)
                                                    <li style="--lane: {{ $entry['lane'] }}"><x-day-mark :$entry /></li>
                                                @endif
                                            @endforeach
                                            @if ($day['more'] > 0)
                                                <li class="month-more"><span aria-hidden="true">+{{ $day['more'] }}</span><span class="sr-only">e mais {{ $day['more'] }}</span></li>
                                            @endif
                                        </ul>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <ol class="month-list" role="list" aria-label="Dias de {{ $title }}">
                @foreach ($agenda as $row)
                    @if (is_null($row['day']))
                        <li class="month-free" wire:key="free-{{ $row['free'] }}">{{ $row['free'] }}: sem festas</li>
                    @else
                        <li wire:key="day-{{ $row['day']['date'] }}" @class(['is-sunday' => $row['day']['weekday'] === 'domingo'])>
                            <h3>
                                <span class="day-number">{{ $row['day']['number'] }}</span>
                                {{ $row['day']['isToday'] ? 'hoje' : $row['day']['weekday'] }}
                            </h3>

                            @if ($row['day']['entries'] === [])
                                <p class="self-center text-sm text-ink-2">Nada marcado para hoje.</p>
                            @else
                                <ul role="list" class="grid gap-2">
                                    @foreach ($row['day']['entries'] as $entry)
                                        <li><x-entry :$entry :with-space="is_null($spaceName)" /></li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endif
                @endforeach
            </ol>
        </div>
    </div>

    <dl class="month-legend">
        @foreach ($legend as [$status, $meaning])
            <div>
                <dt><x-status-badge :$status /></dt>
                <dd>{{ $meaning }}</dd>
            </div>
        @endforeach
    </dl>
</div>
