<div class="@container">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="section-title">Parcelas</h2>

        @if ($editable)
            <x-forms.button x-data x-on:click="document.getElementById('plan-dialog').showModal()">Gerar plano</x-forms.button>
        @endif
    </div>

    <dl class="mt-3 flex flex-wrap gap-x-10 gap-y-3 border-y border-line-strong py-3">
        @foreach (['Total da festa' => $total, 'Já pago' => $paid, 'Falta pagar' => $toSplit] as $label => $value)
            <div>
                <dt class="text-sm text-ink-2">{{ $label }}</dt>
                <dd class="font-display text-2xl font-bold tabular-nums">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    @if (! is_null($warning))
        <p role="status" class="mt-3 notice notice-danger">
            {{ $warning }}
            @if ($editable)
                Gere o plano de novo ou edite uma parcela.
            @endif
        </p>
    @endif

    @if ($rows === [])
        <p class="blank mt-4">
            Nenhuma parcela.
            @if ($editable)
                Use Gerar plano para dividir o total em sinal e parcelas mensais.
            @else
                A festa está em "{{ $statusLabel }}" e o plano não muda mais.
            @endif
        </p>
    @else
        <ul class="mt-4 divide-y divide-line sheet" wire:loading.class="opacity-60">
            @foreach ($rows as $row)
                <li wire:key="installment-{{ $row['id'] }}" class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-2 p-4 @2xl:grid-cols-[minmax(0,1fr)_10rem_16rem]">
                    <div class="min-w-0">
                        <p class="flex flex-wrap items-center gap-2">
                            <strong class="tabular-nums">{{ $row['dueDate'] }}</strong>
                            <span @class([
                                'badge',
                                'is-confirmed' => $row['state'] === 'paid',
                                'is-danger' => $row['state'] === 'overdue',
                                'is-open' => $row['state'] === 'open',
                                'is-cancelled' => $row['state'] === 'cancelled',
                            ])>{{ $row['stateLabel'] }}</span>
                        </p>
                        <p class="mt-1 text-sm break-words text-ink-2">Parcela {{ $row['number'] }}@if ($row['payment'] !== ''). {{ $row['payment'] }}@endif</p>
                    </div>

                    <p @class([
                        'text-end text-lg font-semibold tabular-nums',
                        'text-cancelled line-through' => $row['state'] === 'cancelled',
                    ])>{{ $row['amount'] }}</p>

                    <div class="col-span-2 flex flex-wrap justify-end gap-2 @2xl:col-span-1">
                        @if ($row['canPay'])
                            <x-forms.button x-data x-on:click="$wire.openPayment({{ $row['id'] }}).then(() => document.getElementById('payment-dialog').showModal())" aria-label="Registrar pagamento da parcela {{ $row['number'] }}">Pagar</x-forms.button>
                        @endif
                        @if ($row['canEdit'])
                            <x-forms.button variant="outline" x-data x-on:click="$wire.openEdit({{ $row['id'] }}).then(() => document.getElementById('installment-dialog').showModal())" aria-label="Editar parcela {{ $row['number'] }}">Editar</x-forms.button>
                        @endif
                        @if ($row['canUndo'])
                            <x-forms.button variant="ghost" x-data x-on:click="$wire.openUndo({{ $row['id'] }}).then(() => document.getElementById('undo-dialog').showModal())" aria-label="Desfazer pagamento da parcela {{ $row['number'] }}">Desfazer</x-forms.button>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif

    @if ($editable)
        <x-dialog id="plan-dialog" title="Gerar plano de parcelas">
            <form wire:submit="generate" class="grid gap-5">
                <p class="text-sm text-ink-2">
                    Já pago: <strong class="text-ink tabular-nums">{{ $paid }}</strong>.
                    A dividir: <strong class="text-ink tabular-nums">{{ $toSplit }}</strong>.
                    @if ($openCount > 0)
                        As parcelas em aberto ({{ $openCount }}) serão substituídas; as pagas ficam.
                    @endif
                </p>

                @error('plan')
                    <p role="alert" class="notice notice-danger">{{ $message }}</p>
                @enderror

                <x-money-input wire:model="downPayment" label="Sinal" hint="Sem sinal, deixe vazio" />
                <x-forms.input wire:model="count" label="Parcelas mensais, fora o sinal" type="number" min="0" max="{{ $maxInstallments }}" required />
                <x-forms.input wire:model="firstDueDate" label="Primeiro vencimento (do sinal, se houver)" type="date" required />

                <div class="flex justify-end gap-2">
                    <x-forms.button variant="ghost" x-on:click="$el.closest('dialog').close()">Voltar</x-forms.button>
                    <x-forms.button type="submit" wire:loading.attr="disabled" wire:target="generate">Gerar</x-forms.button>
                </div>
            </form>
        </x-dialog>

        <x-dialog id="installment-dialog" title="Editar parcela">
            <form wire:submit="saveEdit" class="grid gap-5">
                <x-forms.input wire:model="dueDate" label="Vencimento" type="date" required />
                <x-money-input wire:model="amount" label="Valor" required />

                <div class="flex justify-end gap-2">
                    <x-forms.button variant="ghost" x-on:click="$el.closest('dialog').close()">Voltar</x-forms.button>
                    <x-forms.button type="submit" wire:loading.attr="disabled" wire:target="saveEdit">Salvar parcela</x-forms.button>
                </div>
            </form>
        </x-dialog>
    @endif

    <x-dialog id="payment-dialog" title="Registrar pagamento">
        <form wire:submit="pay" class="grid gap-5">
            <x-forms.input wire:model="paidOn" label="Pago em" type="date" max="{{ $today }}" required />

            <x-forms.select wire:model="method" label="Forma de pagamento" required>
                <option value="">Escolha</option>
                @foreach ($methods as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </x-forms.select>

            <div class="flex justify-end gap-2">
                <x-forms.button variant="ghost" x-on:click="$el.closest('dialog').close()">Voltar</x-forms.button>
                <x-forms.button type="submit" wire:loading.attr="disabled" wire:target="pay">Registrar</x-forms.button>
            </div>
        </form>
    </x-dialog>

    @if ($canUndo)
        <x-dialog id="undo-dialog" title="Desfazer o pagamento?">
            <form wire:submit="undo" class="grid gap-5">
                <p class="text-sm text-ink-2">A data e a forma de pagamento saem da parcela. Em festa cancelada ela fica cancelada.</p>

                <div class="flex justify-end gap-2">
                    <x-forms.button variant="ghost" x-on:click="$el.closest('dialog').close()">Voltar</x-forms.button>
                    <x-forms.button type="submit" variant="danger" wire:loading.attr="disabled" wire:target="undo">Desfazer pagamento</x-forms.button>
                </div>
            </form>
        </x-dialog>
    @endif
</div>
