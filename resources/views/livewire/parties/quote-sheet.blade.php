<main class="mx-auto max-w-3xl p-4 md:p-8 print:max-w-none print:p-0">
    <div class="mb-6 flex flex-wrap justify-between gap-3 print:hidden">
        <a href="{{ route('parties.show', $party->id) }}" class="inline-flex min-h-10 pointer-coarse:min-h-11 items-center text-sm font-medium underline">Voltar para a festa</a>
        <x-forms.button onclick="window.print()">Imprimir</x-forms.button>
    </div>

    <article class="sheet p-5 md:p-8 print:rounded-none print:border-0 print:p-0">
        <header class="flex flex-wrap items-end justify-between gap-3 border-b-2 border-ink pb-4">
            <div class="min-w-0">
                <p class="text-sm text-ink-2">{{ $companyName }}, {{ $today }}</p>
                <h1 class="page-title">Orçamento {{ $party->id }}</h1>
                <p class="break-words text-lg">{{ $party->title }}</p>
            </div>
            <x-status-badge :status="$party->status" />
        </header>

        <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
            <div>
                <dt class="text-ink-2">Cliente</dt>
                <dd class="break-words font-semibold">{{ $party->customer->name }}</dd>
            </div>
            <div>
                <dt class="text-ink-2">Espaço</dt>
                <dd class="break-words font-semibold">{{ $party->space->name }}</dd>
            </div>
            <div>
                <dt class="text-ink-2">Período</dt>
                <dd class="font-semibold tabular-nums">{{ $period }}</dd>
            </div>
            <div>
                <dt class="text-ink-2">Convidados</dt>
                <dd class="font-semibold tabular-nums">{{ $party->guests }}</dd>
            </div>
        </dl>

        <table class="mt-6 w-full table-fixed border-collapse text-sm">
            <caption class="sr-only">Itens do orçamento</caption>
            <thead>
                <tr class="border-b border-ink text-start">
                    <th scope="col" class="py-2 text-start">Item</th>
                    <th scope="col" class="w-12 py-2 pe-2 text-end">Qtd.</th>
                    <th scope="col" class="hidden w-32 py-2 text-end sm:table-cell print:table-cell">Unitário</th>
                    <th scope="col" class="w-28 py-2 text-end sm:w-32 print:w-32">Valor</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($lines as $line)
                    <tr class="break-inside-avoid border-b border-line align-top">
                        <td class="break-words py-2 pe-2">{{ $line['description'] }}</td>
                        <td class="py-2 pe-2 text-end tabular-nums">{{ $line['quantity'] }}</td>
                        <td class="hidden py-2 text-end tabular-nums sm:table-cell print:table-cell">{{ $line['unit'] }}</td>
                        <td class="py-2 text-end tabular-nums">{{ $line['subtotal'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <dl class="ms-auto mt-4 grid w-full max-w-xs break-inside-avoid grid-cols-[1fr_auto] gap-y-1 text-sm">
            <dt class="text-ink-2">Soma dos itens</dt>
            <dd class="text-end tabular-nums">{{ $subtotal }}</dd>
            <dt class="text-ink-2">Desconto</dt>
            <dd class="text-end tabular-nums">{{ $discount }}</dd>
            <dt class="border-t-2 border-ink pt-2 text-lg font-bold">Total</dt>
            <dd class="border-t-2 border-ink pt-2 text-end text-lg font-bold tabular-nums">{{ $total }}</dd>
        </dl>

        <p class="mt-6 text-sm font-semibold">{{ is_null($validUntil) ? 'Sem prazo de validade definido.' : 'Válido até '.$validUntil.'.' }}</p>
        <p class="text-sm text-ink-2">Este orçamento não reserva a data.</p>

        @if (filled($party->notes))
            <h2 class="mt-6 font-bold">Observações</h2>
            <p class="whitespace-pre-line break-words text-sm">{{ $party->notes }}</p>
        @endif
    </article>
</main>
