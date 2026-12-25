<div>
    <h1 class="page-title">Financeiro</h1>

    <div role="group" aria-label="Escolher a lista de parcelas" class="ledger-heads mt-6">
        @foreach ($summary as $key => $item)
            <button
                type="button"
                wire:key="summary-{{ $key }}"
                wire:click="show('{{ $key }}')"
                aria-pressed="{{ $current === $key ? 'true' : 'false' }}"
            >
                <span class="font-medium">{{ $item['label'] }}</span>
                <strong>{{ $item['total'] }}</strong>
                <span class="text-ink-2 tabular-nums">{{ $item['count'] }}</span>
            </button>
        @endforeach
    </div>

    <div class="mt-6" wire:loading.class="opacity-60">
        @if ($rows === [])
            <p class="blank">{{ $emptyMessage }}</p>
        @else
            <table class="ledger" role="table">
                <caption class="sr-only">Parcelas: {{ $summary[$current]['label'] }}</caption>
                <thead role="rowgroup">
                    <tr role="row">
                        <th scope="col" role="columnheader">{{ $dateLabel }}</th>
                        <th scope="col" role="columnheader">Festa</th>
                        <th scope="col" role="columnheader">Situação</th>
                        <th scope="col" role="columnheader" class="is-amount">Valor</th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                    @foreach ($rows as $row)
                        <tr role="row" wire:key="installment-{{ $row['id'] }}">
                            <td role="cell" class="is-date"><span class="day-number">{{ $row['day'] }}</span> <span class="text-xs text-ink-2">{{ $row['month'] }}</span></td>
                            <td role="cell">
                                <a href="{{ $row['url'] }}" wire:navigate class="ledger-link">{{ $row['title'] }}</a>
                                <span class="block text-sm text-ink-2">{{ $row['customer'] }}, parcela {{ $row['number'] }}</span>
                                @if ($row['note'] !== '')
                                    <span @class([
                                        'block text-sm font-medium',
                                        'text-danger' => $current === 'atrasadas',
                                        'text-confirmed' => $current === 'recebidas',
                                    ])>{{ $row['note'] }}</span>
                                @endif
                            </td>
                            <td role="cell"><x-status-badge :status="$row['status']" /></td>
                            <td role="cell" class="is-amount">{{ $row['amount'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <x-pager :paginator="$installments" />
</div>
