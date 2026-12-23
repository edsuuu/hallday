<div class="max-w-6xl">
    <header class="flex items-end gap-4 md:gap-6">
        <span class="folio" aria-hidden="true">{{ $day }}</span>
        <div>
            <h1 class="page-title">Hoje</h1>
            <p class="mt-1.5 text-sm text-ink-2 sm:text-base">{{ $date }}</p>
        </div>
    </header>

    <div class="mt-8 grid items-start gap-10 xl:grid-cols-[minmax(0,1fr)_23rem]">
        <div class="grid min-w-0 grid-cols-1 gap-8">
            <section aria-labelledby="today-parties">
                <h2 id="today-parties" class="section-title border-b-2 border-ink pb-2">Festas em andamento e nos próximos 7 dias</h2>

                @if ($parties === [])
                    <p class="blank">Nenhuma festa em andamento nem nos próximos 7 dias.</p>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($parties as $row)
                            <li wire:key="party-{{ $row['id'] }}">
                                <a href="{{ $row['url'] }}" wire:navigate @class([
                                    'grid grid-cols-[4.5rem_minmax(0,1fr)] items-center gap-x-4 gap-y-2 border-s-4 px-2 py-4 row-link sm:grid-cols-[4.5rem_minmax(0,1fr)_auto]',
                                    'border-s-brand bg-surface' => $row['ongoing'],
                                    'border-s-transparent' => ! $row['ongoing'],
                                ])>
                                    <span class="text-center">
                                        <span class="sr-only">Dia</span>
                                        <span class="day-number block">{{ $row['day'] }}</span>
                                        <span class="block text-xs text-ink-2">{{ $row['month'] }}</span>
                                    </span>
                                    <span class="min-w-0 break-words">
                                        @if ($row['ongoing'])
                                            <span class="block text-sm font-bold text-brand">Em andamento</span>
                                        @endif
                                        <strong class="block text-lg">{{ $row['title'] }}</strong>
                                        <span class="block text-sm text-ink-2">{{ $row['detail'] }}</span>
                                        <span class="block text-sm tabular-nums">{{ $row['when'] }}</span>
                                    </span>
                                    <span class="col-start-2 sm:col-start-auto"><x-status-badge :status="$row['status']" /></span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section aria-labelledby="today-due">
                <h2 id="today-due" class="section-title border-b-2 border-ink pb-2">Parcelas que vencem em 7 dias</h2>

                @if ($dueInstallments === [])
                    <p class="blank">Nenhuma parcela vence nos próximos 7 dias.</p>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($dueInstallments as $row)
                            <li wire:key="due-{{ $row['id'] }}">
                                <a href="{{ $row['url'] }}" wire:navigate class="flex items-center justify-between gap-3 px-2 py-3 row-link">
                                    <span class="min-w-0 break-words">
                                        <strong class="block">{{ $row['title'] }}</strong>
                                        <span class="block text-sm text-ink-2">{{ $row['detail'] }}</span>
                                    </span>
                                    <span class="shrink-0 font-semibold tabular-nums">{{ $row['amount'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        <aside aria-label="Pendências" class="min-w-0 sheet divide-y divide-line-strong">
            @foreach ([
                ['Parcelas atrasadas', $overdueInstallments, 'Nenhuma parcela atrasada.'],
                ['Pré-reservas vencidas', $expiredHolds, 'Nenhuma pré-reserva vencida.'],
                ['Tarefas atrasadas', $overdueTasks, 'Nenhuma tarefa atrasada.'],
            ] as $index => [$heading, $rows, $empty])
                <section wire:key="pending-{{ $index }}" class="p-4">
                    <h2 @class(['section-title flex items-baseline justify-between gap-2', 'text-danger' => $rows !== []])>
                        {{ $heading }}
                        @if ($rows !== [])
                            <span class="day-number text-3xl!">{{ count($rows) }}</span>
                        @endif
                    </h2>

                    @if ($rows === [])
                        <p class="mt-1 text-sm text-ink-2">{{ $empty }}</p>
                    @else
                        <ul class="mt-2 divide-y divide-line">
                            @foreach ($rows as $row)
                                <li wire:key="pending-{{ $index }}-{{ $row['id'] }}">
                                    <a href="{{ $row['url'] }}" wire:navigate class="row-link -mx-2 block px-2 py-2 break-words">
                                        <strong class="block text-sm">{{ $row['title'] }}</strong>
                                        <span class="block text-sm text-ink-2">{{ $row['detail'] }}</span>
                                        @isset($row['amount'])
                                            <span class="block text-sm font-semibold tabular-nums">{{ $row['amount'] }}</span>
                                        @endisset
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endforeach
        </aside>
    </div>
</div>
