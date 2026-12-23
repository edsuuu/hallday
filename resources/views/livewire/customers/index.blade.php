<div class="max-w-6xl">
    <h1 class="page-title">Clientes</h1>

    <div class="mt-6 grid items-start gap-6 xl:grid-cols-[20rem_minmax(0,1fr)]">
        <form wire:submit="save" class="grid gap-4 sheet p-5">
            <h2 class="section-title">{{ is_null($editingId) ? 'Novo cliente' : 'Editar cliente' }}</h2>

            <x-forms.input wire:model="name" id="customer-name" label="Nome" required maxlength="120" />
            <x-forms.input wire:model="phone" label="Telefone" type="tel" maxlength="40" />
            <x-forms.input wire:model="email" label="E-mail" type="email" maxlength="255" />
            <x-forms.input wire:model="document" label="CPF ou CNPJ" maxlength="40" />
            <x-forms.textarea wire:model="notes" label="Observações" rows="3" maxlength="5000" />

            <div class="flex flex-wrap gap-2">
                <x-forms.button type="submit" wire:loading.attr="disabled" wire:target="save">Salvar cliente</x-forms.button>
                @if (! is_null($editingId))
                    <x-forms.button variant="ghost" wire:click="cancel">Cancelar edição</x-forms.button>
                @endif
            </div>
        </form>

        <div class="min-w-0">
            <x-forms.input wire:model.live.debounce.300ms="search" label="Buscar por nome, telefone ou e-mail" type="search" />

            <div class="mt-4 sheet" wire:loading.class="opacity-60" wire:target="search">
                @if ($customers->isEmpty())
                    <p class="blank">Nenhum cliente encontrado.</p>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($customers as $customer)
                            <li wire:key="customer-{{ $customer->id }}" class="flex items-center justify-between gap-3 px-4 py-3">
                                <span class="min-w-0 break-words">
                                    <strong class="block">{{ $customer->name }}</strong>
                                    <span class="block text-sm text-ink-2 tabular-nums">{{ collect([$customer->phone, $customer->email])->filter()->implode(', ') ?: 'Sem contato' }}</span>
                                </span>
                                <x-forms.button variant="outline" wire:click="edit({{ $customer->id }})" aria-label="Editar {{ $customer->name }}">Editar</x-forms.button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <x-pager :paginator="$customers" />
        </div>
    </div>
</div>
