<div class="max-w-6xl">
    <h1 class="page-title">Tarefas</h1>
    <p class="mt-1 text-sm text-ink-2">O que está atrasado e o que vence em 7 dias. Atribuir e concluir é na ficha da festa.</p>

    @if ($overdue === [] && $upcoming === [])
        <p class="mt-6 blank">Nada atrasado nem para os próximos 7 dias.</p>
    @endif

    @foreach ([['Atrasadas', $overdue, true], ['Próximos 7 dias', $upcoming, false]] as [$heading, $rows, $late])
        @if ($rows !== [])
            <section class="mt-6">
                <h2 @class(['flex items-baseline gap-2 section-title border-b-2 pb-2', 'border-danger text-danger' => $late, 'border-ink' => ! $late])>
                    {{ $heading }}
                    <span class="text-sm font-medium tabular-nums">{{ count($rows) }}</span>
                </h2>

                <ul class="divide-y divide-line">
                    @foreach ($rows as $row)
                        <li wire:key="task-{{ $row['id'] }}">
                            <a href="{{ $row['url'] }}" wire:navigate class="grid grid-cols-[4.5rem_minmax(0,1fr)] items-center gap-x-4 gap-y-1 px-2 py-3 row-link sm:grid-cols-[4.5rem_minmax(0,1fr)_14rem]">
                                <span class="text-center">
                                    <span class="sr-only">Prazo</span>
                                    <span @class(['day-number block', 'text-danger' => $late])>{{ $row['day'] }}</span>
                                    <span class="block text-xs text-ink-2">{{ $row['month'] }}</span>
                                </span>
                                <span class="min-w-0 break-words">
                                    <strong class="block">{{ $row['title'] }}</strong>
                                    <span class="block text-sm text-ink-2">{{ $row['party'] }}</span>
                                </span>
                                <span class="col-start-2 text-sm break-words text-ink-2 sm:col-start-auto sm:text-end">{{ $row['assignee'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    @endforeach
</div>
