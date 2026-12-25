<div @class(['day-page', 'leaf' => $isChosen])>
    <a href="{{ $monthUrl }}" wire:navigate class="btn btn-ghost -ms-2 mb-4 lg:hidden">Voltar ao mês</a>

    <header class="flex items-end gap-4">
        <span class="folio" aria-hidden="true">{{ $number }}</span>
        <div>
            <{{ $isChosen ? 'h1' : 'h2' }} class="page-title"><span class="sr-only">{{ $number }}, </span><span class="inline-block first-letter:uppercase">{{ $weekday }}</span></{{ $isChosen ? 'h1' : 'h2' }}>
            <p class="mt-1 text-ink-2">{{ $month }}</p>
        </div>
        @if ($isToday)
            <span class="ribbon">hoje</span>
        @endif
    </header>

    @if ($parties === [])
        <p class="blank mt-8">Dia livre: nenhuma festa nem orçamento.</p>
    @else
        <ul class="day-parties" role="list">
            @foreach ($parties as $party)
                <li wire:key="party-{{ $party['id'] }}">
                    <div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-4">
                        <div class="min-w-0 flex-1 basis-56">
                            <h2 class="section-title wrap-anywhere">{{ $party['title'] }}</h2>
                            <p class="mt-1 wrap-anywhere">{{ $party['space'] }}, {{ $party['time'] }}</p>
                            <p class="text-sm wrap-anywhere text-ink-2">{{ $party['customer'] }}</p>
                        </div>
                        <x-stamp :status="$party['status']" />
                    </div>

                    <dl class="facts mt-4">
                        @foreach ($party['facts'] as $label => $value)
                            <div>
                                <dt>{{ $label }}</dt>
                                <dd>{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    <a href="{{ $party['url'] }}" wire:navigate class="btn btn-outline mt-4">Abrir ficha<span class="sr-only"> de {{ $party['title'] }}</span></a>
                </li>
            @endforeach
        </ul>

        <p class="blank mt-8">Nada mais marcado neste dia.</p>
    @endif
</div>
