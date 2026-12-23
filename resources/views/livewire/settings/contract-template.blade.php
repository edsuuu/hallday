<div class="max-w-6xl">
    <h1 class="page-title">Modelo de contrato</h1>
    <p class="mt-1 text-sm text-ink-2">Contrato já gerado não muda. Se ele ainda não foi assinado, será preciso gerar de novo para confirmar a festa.</p>

    <form wire:submit="save" class="mt-6 grid gap-5 sheet p-5">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-forms.input wire:model="companyName" label="Nome do negócio" maxlength="120" />
            <x-forms.input wire:model="companyDocument" label="CNPJ ou CPF" maxlength="40" />
            <div class="sm:col-span-2">
                <x-forms.input wire:model="companyAddress" label="Endereço" maxlength="255" />
            </div>
        </div>

        <x-forms.textarea wire:model="template" label="Texto do contrato, sem formatação" rows="20" maxlength="20000" required />

        <div>
            <h2 class="text-sm font-semibold">Marcadores aceitos</h2>
            <ul class="mt-2 flex flex-wrap gap-2">
                @foreach ($placeholders as $placeholder)
                    <li class="rounded-sm border border-line px-1.5 py-0.5 font-mono text-xs">{{ $placeholder }}</li>
                @endforeach
            </ul>
        </div>

        <div class="flex justify-end">
            <x-forms.button type="submit" wire:loading.attr="disabled" wire:target="save">Salvar modelo</x-forms.button>
        </div>
    </form>
</div>
