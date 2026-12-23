<div>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="section-title">Contrato</h2>

        <div class="flex flex-wrap gap-2">
            @if (! is_null($body))
                <a href="{{ $printUrl }}" target="_blank" class="btn btn-outline">Imprimir contrato</a>
            @endif

            @if ($canGenerate)
                <x-forms.button :variant="is_null($body) ? 'primary' : 'outline'" wire:click="generate" wire:loading.attr="disabled" wire:target="generate">{{ is_null($body) ? 'Gerar contrato' : 'Gerar de novo' }}</x-forms.button>
            @endif

            @if ($canSign && ! $outdated)
                <x-forms.button x-data x-on:click="$wire.openSignature().then(() => document.getElementById('signature-dialog').showModal())">Registrar assinatura</x-forms.button>
            @endif
        </div>
    </div>

    @if ($outdated)
        <p role="status" class="mt-3 notice notice-danger">
            Contrato desatualizado, gere de novo. A festa, o cliente, as parcelas ou o modelo mudaram depois dele.
        </p>
    @endif

    @if (is_null($body))
        <p class="blank mt-4">
            Nenhum contrato.
            @if ($canGenerate)
                As parcelas precisam somar o total antes de gerar.
            @else
                A festa está em "{{ $statusLabel }}": o contrato só é gerado em pré-reserva.
            @endif
        </p>
    @else
        <p class="mt-3 text-sm text-ink-2">
            {{ $generated }}.
            @if (! is_null($signature))
                <strong class="text-ink">{{ $signature }}.</strong>
            @else
                Ainda não assinado.
            @endif
        </p>

        @if (filled($signedNote))
            <p class="mt-1 break-words text-sm text-ink-2">Observação: {{ $signedNote }}</p>
        @endif

        <div tabindex="0" role="region" aria-label="Texto do contrato" class="mt-3 max-h-[32rem] overflow-y-auto sheet p-5 text-sm break-words whitespace-pre-wrap">{{ $body }}</div>
    @endif

    @if ($canSign)
        <x-dialog id="signature-dialog" title="Registrar assinatura">
            <form wire:submit="confirm" class="grid gap-5">
                <p class="text-sm text-ink-2">A festa passa para Confirmada. Itens, valores, parcelas em aberto e o contrato não mudam mais.</p>

                <x-forms.input wire:model="signedOn" label="Assinado em" type="date" max="{{ $today }}" required />
                <x-forms.textarea wire:model="note" label="Observação (opcional)" rows="2" maxlength="500" />

                <div class="flex justify-end gap-2">
                    <x-forms.button variant="ghost" x-on:click="$el.closest('dialog').close()">Voltar</x-forms.button>
                    <x-forms.button type="submit" wire:loading.attr="disabled" wire:target="confirm">Confirmar festa</x-forms.button>
                </div>
            </form>
        </x-dialog>
    @endif
</div>
