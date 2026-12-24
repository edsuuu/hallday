<div x-data wire:ignore.self class="flex flex-col">
    <header class="flex flex-wrap items-end justify-between gap-x-10 gap-y-5">
        <div class="flex items-end gap-4 md:gap-6">
            <span class="folio" aria-hidden="true">{{ $monthNumber }}</span>

            <div aria-live="polite">
                <h1 class="page-title first-letter:uppercase">{{ $title }}</h1>
                <p class="mt-1.5 text-sm text-ink-2">
                    @if ($count === 0)
                        Nenhuma festa em {{ $title }}@if (! is_null($spaceName)), {{ $spaceName }}@endif.
                    @else
                        {{ $count }} {{ $count === 1 ? 'festa' : 'festas' }} no mês{{ is_null($spaceName) ? '' : ', '.$spaceName }}.
                    @endif
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-end gap-2 max-sm:w-full">
            <div class="w-52 max-sm:w-full">
                <x-forms.select wire:model.live="space" label="Espaço">
                    <option value="">Todos</option>
                    @foreach ($spaces as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </x-forms.select>
            </div>

            <div role="group" aria-label="Mudar de mês" class="flex gap-2 max-sm:w-full max-sm:justify-between">
                <x-forms.button variant="outline" class="ps-2 max-[22rem]:gap-1 max-sm:pe-2" wire:click="previousMonth" x-on:click="$root.dataset.turn = 'previous'">
                    <x-icon name="chevron-left" class="size-4" />
                    <span><span class="sr-only">Mês anterior:</span> {{ $previous }}</span>
                </x-forms.button>
                <x-forms.button variant="outline" class="max-[22rem]:px-3" wire:click="currentMonth" x-on:click="$root.dataset.turn = ''">Hoje</x-forms.button>
                <x-forms.button variant="outline" class="pe-2 max-[22rem]:gap-1 max-sm:ps-2" wire:click="nextMonth" x-on:click="$root.dataset.turn = 'next'">
                    <span><span class="sr-only">Próximo mês:</span> {{ $next }}</span>
                    <x-icon name="chevron-right" class="size-4" />
                </x-forms.button>
            </div>

            <a href="{{ route('parties.create') }}" wire:navigate class="btn btn-primary max-sm:w-full">Novo orçamento</a>
        </div>
    </header>

    <dl class="mt-6 flex max-sm:order-last flex-wrap gap-x-5 gap-y-2 text-sm">
        @foreach ($legend as [$status, $meaning])
            <div class="flex items-center gap-2">
                <dt><x-status-badge :$status /></dt>
                <dd class="text-ink-2">{{ $meaning }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="month mt-3" wire:loading.class="opacity-60">
        <div class="month-turn" wire:key="month-{{ $title }}">
            <table class="month-table" role="table">
                <caption class="sr-only">Festas de {{ $title }}</caption>
                <thead role="rowgroup">
                    <tr role="row">
                        @foreach ($weekdays as $weekday)
                            <th scope="col" role="columnheader" @class(['is-sunday' => $loop->first])>{{ $weekday }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody role="rowgroup">
                    @foreach ($weeks as $week => $days)
                        <tr role="row" class="month-week" wire:key="week-{{ $week }}" style="--lanes: {{ $lanes[$week] }}">
                            @foreach ($days as $day)
                                <td
                                    role="cell"
                                    data-date="{{ $day['date'] }}"
                                    @class(['month-day', 'is-outside' => ! $day['inMonth'], 'is-today' => $day['isToday'], 'is-sunday' => $loop->first && $day['inMonth'] && ! $day['isToday']])
                                >
                                    <time datetime="{{ $day['date'] }}" @if ($day['isToday']) aria-current="date" @endif class="day-number">{{ $day['number'] }}</time>

                                    @if ($day['entries'] !== [])
                                        <ul role="list">
                                            @foreach ($day['entries'] as $entry)
                                                <li style="--lane: {{ $entry['lane'] }}"><x-entry :$entry :with-space="is_null($spaceName)" /></li>
                                            @endforeach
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
                        <li wire:key="day-{{ $row['day']['date'] }}" @class(['is-today' => $row['day']['isToday'], 'is-sunday' => $row['day']['weekday'] === 'domingo'])>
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
</div>
