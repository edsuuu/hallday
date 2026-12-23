<div class="max-w-6xl">
    <h1 class="page-title">Financeiro</h1>

    <div role="group" aria-label="Escolher a lista de parcelas" class="mt-6 grid divide-y divide-line border-t-2 border-b border-t-ink border-b-line-strong sm:grid-cols-3 sm:divide-x sm:divide-y-0">
        @foreach ($summary as $key => $item)
            <button
                type="button"
                wire:key="summary-{{ $key }}"
                wire:click="show('{{ $key }}')"
                aria-pressed="{{ $current === $key ? 'true' : 'false' }}"
                @class([
                    'cursor-pointer border-s-4 px-4 py-3 text-start hover:bg-surface-2',
                    'border-s-brand bg-surface' => $current === $key,
                    'border-s-transparent' => $current !== $key,
                ])
            >
                <span class="block text-sm font-medium">{{ $item['label'] }}</span>
                <span class="block font-display text-2xl font-bold sm:max-xl:text-xl tabular-nums">{{ $item['total'] }}</span>
                <span class="block text-sm text-ink-2 tabular-nums">{{ $item['count'] }}</span>
            </button>
        @endforeach
    </div>

    <div class="mt-6" wire:loading.class="opacity-60">
        @if ($rows === [])
            <p class="blank">{{ $emptyMessage }}</p>
        @else
            <ul class="divide-y divide-line sheet">
                @foreach ($rows as $row)
                    <li wire:key="installment-{{ $row['id'] }}">
                        <a href="{{ $row['url'] }}" wire:navigate class="grid grid-cols-[4.5rem_minmax(0,1fr)] items-center gap-x-4 gap-y-2 p-4 row-link sm:grid-cols-[4.5rem_minmax(0,1fr)_auto]">
                            <span class="text-center">
                                <span class="sr-only">{{ $dateLabel }}</span>
                                <span class="day-number block">{{ $row['day'] }}</span>
                                <span class="block text-xs text-ink-2">{{ $row['month'] }}</span>
                            </span>

                            <span class="min-w-0 break-words">
                                <strong class="block">{{ $row['title'] }}</strong>
                                <span class="block text-sm text-ink-2">{{ $row['customer'] }}, parcela {{ $row['number'] }}</span>
                                @if ($row['note'] !== '')
                                    <span @class([
                                        'block text-sm font-medium',
                                        'text-danger' => $current === 'atrasadas',
                                        'text-confirmed' => $current === 'recebidas',
                                    ])>{{ $row['note'] }}</span>
                                @endif
                            </span>

                            <span class="col-span-2 flex items-center justify-between gap-3 sm:col-span-1 sm:justify-end">
                                <x-status-badge :status="$row['status']" />
                                <span class="min-w-28 text-end text-lg font-semibold tabular-nums">{{ $row['amount'] }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <x-pager :paginator="$installments" />
</div>
