<div>
    <h1 class="page-title">Pacotes</h1>
    <p class="mt-1 text-sm text-ink-2">Mudar o preço não altera orçamentos já criados. Pacote desativado sai dos orçamentos novos.</p>

    <div class="mt-6 grid grid-cols-1 gap-8">
        <form wire:submit="save" class="grid gap-4 sheet p-5 @lg:grid-cols-2">
            <h2 class="section-title @lg:col-span-2">{{ is_null($editingId) ? 'Novo pacote' : 'Editar pacote' }}</h2>

            <x-forms.input wire:model="name" id="package-name" label="Nome" required maxlength="120" />
            <x-money-input wire:model="price" label="Preço" required />
            <div class="@lg:col-span-2">
                <x-forms.checkbox wire:model="perGuest" label="Preço por convidado" />
            </div>
            <div class="@lg:col-span-2">
                <x-forms.textarea wire:model="description" label="Descrição" rows="2" maxlength="2000" />
            </div>

            <div class="flex flex-wrap gap-2 @lg:col-span-2">
                <x-forms.button type="submit" wire:loading.attr="disabled" wire:target="save">Salvar pacote</x-forms.button>
                @if (! is_null($editingId))
                    <x-forms.button variant="ghost" wire:click="cancel">Cancelar edição</x-forms.button>
                @endif
            </div>
        </form>

        <div class="min-w-0 sheet">
            @if ($packages === [])
                <p class="blank">Nenhum pacote cadastrado.</p>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($packages as $package)
                        <li wire:key="package-{{ $package['id'] }}" class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                            <span class="min-w-0 flex-1 basis-48 break-words">
                                <strong class="block">{{ $package['name'] }}</strong>
                                <span class="block text-sm text-ink-2 tabular-nums">{{ $package['detail'] }}</span>
                                @if (filled($package['description']))
                                    <span class="block text-sm text-ink-2">{{ $package['description'] }}</span>
                                @endif
                                @if (! $package['active'])
                                    <span class="mt-1 inline-block badge is-open">Desativado</span>
                                @endif
                            </span>
                            <span class="flex gap-2">
                                <x-forms.button variant="outline" wire:click="edit({{ $package['id'] }})" aria-label="Editar {{ $package['name'] }}">Editar</x-forms.button>
                                <x-forms.button variant="ghost" wire:click="setActive({{ $package['id'] }}, {{ $package['active'] ? 'false' : 'true' }})" aria-label="{{ $package['active'] ? 'Desativar' : 'Reativar' }} {{ $package['name'] }}">{{ $package['active'] ? 'Desativar' : 'Reativar' }}</x-forms.button>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</div>
