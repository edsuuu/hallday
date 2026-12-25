<div>
    <h1 class="page-title">Espaços</h1>
    <p class="mt-1 text-sm text-ink-2">Mudar o preço não altera orçamentos já criados. Espaço desativado sai dos orçamentos novos.</p>

    <div class="mt-6 grid grid-cols-1 gap-8">
        <form wire:submit="save" class="grid gap-4 sheet p-5 @lg:grid-cols-2">
            <h2 class="section-title @lg:col-span-2">{{ is_null($editingId) ? 'Novo espaço' : 'Editar espaço' }}</h2>

            <div class="@lg:col-span-2">
                <x-forms.input wire:model="name" id="space-name" label="Nome" required maxlength="120" />
            </div>
            <x-forms.input wire:model="capacity" label="Capacidade (pessoas)" type="number" min="1" required />
            <x-money-input wire:model="price" label="Preço da locação" required />

            <div class="flex flex-wrap gap-2 @lg:col-span-2">
                <x-forms.button type="submit" wire:loading.attr="disabled" wire:target="save">Salvar espaço</x-forms.button>
                @if (! is_null($editingId))
                    <x-forms.button variant="ghost" wire:click="cancel">Cancelar edição</x-forms.button>
                @endif
            </div>
        </form>

        <div class="min-w-0 sheet">
            @if ($spaces === [])
                <p class="blank">Nenhum espaço cadastrado. Cadastre o primeiro para fazer orçamentos.</p>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($spaces as $space)
                        <li wire:key="space-{{ $space['id'] }}" class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                            <span class="min-w-0 flex-1 basis-48 break-words">
                                <strong class="block">{{ $space['name'] }}</strong>
                                <span class="block text-sm text-ink-2 tabular-nums">{{ $space['detail'] }}</span>
                                @if (! $space['active'])
                                    <span class="mt-1 inline-block badge is-open">Desativado</span>
                                @endif
                            </span>
                            <span class="flex gap-2">
                                <x-forms.button variant="outline" wire:click="edit({{ $space['id'] }})" aria-label="Editar {{ $space['name'] }}">Editar</x-forms.button>
                                <x-forms.button variant="ghost" wire:click="setActive({{ $space['id'] }}, {{ $space['active'] ? 'false' : 'true' }})" aria-label="{{ $space['active'] ? 'Desativar' : 'Reativar' }} {{ $space['name'] }}">{{ $space['active'] ? 'Desativar' : 'Reativar' }}</x-forms.button>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</div>
