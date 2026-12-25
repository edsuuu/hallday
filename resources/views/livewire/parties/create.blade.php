<div class="max-w-3xl">
    <h1 class="page-title">Novo orçamento</h1>
    <p class="mt-1 text-sm text-ink-2">Orçamento não segura a data. Para segurar, reserve na ficha da festa.</p>

    <form wire:submit="save" class="mt-6 grid gap-5 sheet p-5 @lg:grid-cols-2">
        <div class="@lg:col-span-2">
            <x-forms.input wire:model="title" label="Título" type="text" required maxlength="120" placeholder="Aniversário de 15 anos" />
        </div>

        <fieldset class="grid gap-4 @lg:col-span-2 @lg:grid-cols-2">
            <legend class="sr-only">Cliente</legend>

            <div class="@lg:col-span-2">
                <x-forms.checkbox wire:model.live="newCustomer" label="Cadastrar cliente novo" />
            </div>

            @if ($newCustomer)
                <div class="@lg:col-span-2" wire:key="customer-name">
                    <x-forms.input wire:model="customerName" label="Nome do cliente" required maxlength="120" />
                </div>
                <x-forms.input wire:model="customerPhone" label="Telefone" type="tel" maxlength="40" />
                <x-forms.input wire:model="customerEmail" label="E-mail" type="email" maxlength="255" />
            @else
                <div wire:key="customer-search">
                    <x-forms.input wire:model.live.debounce.300ms="customerSearch" label="Buscar cliente" type="search" placeholder="Parte do nome" />
                </div>

                <div wire:key="customer-select">
                    <x-forms.select wire:model="customerId" label="Cliente" required>
                        <option value="">{{ $customers->isEmpty() ? 'Nenhum cliente encontrado' : 'Escolha' }}</option>
                        @foreach ($customers as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </x-forms.select>

                    @if ($customersTruncated)
                        <p class="mt-1 text-xs text-ink-2">Há mais clientes: use a busca.</p>
                    @endif
                </div>
            @endif
        </fieldset>

        <div class="@lg:col-span-2">
            <x-forms.select wire:model.live="spaceId" label="Espaço" required>
                <option value="">Escolha</option>
                @foreach ($spaces as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </x-forms.select>
        </div>

        <x-forms.input wire:model.live.blur="startsOn" label="Data de início" type="date" required />
        <x-forms.input wire:model.live.blur="startsAt" label="Hora de início" type="time" step="1800" required />
        <x-forms.input wire:model.live.blur="endsOn" label="Data do fim" type="date" required />
        <x-forms.input wire:model.live.blur="endsAt" label="Hora do fim" type="time" step="1800" required />

        <div role="status" class="@lg:col-span-2">
            @if (! is_null($availability))
                <p @class([
                    'notice',
                    'notice-success' => $availability['free'],
                    'notice-danger' => ! $availability['free'],
                ])>{{ $availability['message'] }}</p>
            @endif
        </div>

        <x-forms.input wire:model="guests" label="Convidados" type="number" min="1" inputmode="numeric" required />
        <x-money-input wire:model="discount" label="Desconto" />
        <x-forms.input wire:model="validUntil" label="Orçamento válido até" type="date" />

        <p class="self-end text-sm text-ink-2">Pacotes e extras entram na aba Itens da festa.</p>

        <div class="@lg:col-span-2">
            <x-forms.button type="submit" wire:loading.attr="disabled" wire:target="save">Criar orçamento</x-forms.button>
        </div>
    </form>
</div>
