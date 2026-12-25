<div>
    <h1 class="page-title">Clientes</h1>

    <div class="mt-6 grid grid-cols-1 gap-8">
        <form wire:submit="save" class="grid gap-4 sheet p-5 @lg:grid-cols-2">
            <h2 class="section-title @lg:col-span-2">{{ is_null($editingId) ? 'Novo cliente' : 'Editar cliente' }}</h2>

            <x-forms.input wire:model="name" id="customer-name" label="Nome" required maxlength="120" />
            <x-forms.input wire:model="document" label="CPF ou CNPJ" maxlength="40" />
            <x-forms.input wire:model="phone" label="Telefone" type="tel" maxlength="40" />
            <x-forms.input wire:model="email" label="E-mail" type="email" maxlength="255" />
            <div class="@lg:col-span-2">
                <x-forms.textarea wire:model="notes" label="Observações" rows="2" maxlength="5000" />
            </div>

            <div class="flex flex-wrap gap-2 @lg:col-span-2">
                <x-forms.button type="submit" wire:loading.attr="disabled" wire:target="save">Salvar cliente</x-forms.button>
                @if (! is_null($editingId))
                    <x-forms.button variant="ghost" wire:click="cancel">Cancelar edição</x-forms.button>
                @endif
            </div>
        </form>

        <div class="min-w-0">
            <x-forms.input wire:model.live.debounce.300ms="search" label="Buscar por nome, telefone ou e-mail" type="search" />

            <div class="mt-4" wire:loading.class="opacity-60" wire:target="search">
                @if ($customers->isEmpty())
                    <p class="blank">Nenhum cliente encontrado.</p>
                @else
                    <table class="ledger" role="table">
                        <caption class="sr-only">Clientes</caption>
                        <thead role="rowgroup">
                            <tr role="row">
                                <th scope="col" role="columnheader">Nome</th>
                                <th scope="col" role="columnheader">Contato</th>
                                <th scope="col" role="columnheader"><span class="sr-only">Ações</span></th>
                            </tr>
                        </thead>
                        <tbody role="rowgroup">
                            @foreach ($customers as $customer)
                                <tr role="row" wire:key="customer-{{ $customer->id }}">
                                    <td role="cell"><strong>{{ $customer->name }}</strong></td>
                                    <td role="cell" class="text-sm text-ink-2 tabular-nums">{{ collect([$customer->phone, $customer->email])->filter()->implode(', ') ?: 'Sem contato' }}</td>
                                    <td role="cell" class="is-amount"><x-forms.button variant="outline" wire:click="edit({{ $customer->id }})" aria-label="Editar {{ $customer->name }}">Editar</x-forms.button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            <x-pager :paginator="$customers" />
        </div>
    </div>
</div>
