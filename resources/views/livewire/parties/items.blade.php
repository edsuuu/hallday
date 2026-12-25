<div class="@container">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="section-title">Itens</h2>

        <a
            href="{{ $printUrl }}"
            target="_blank"
            class="btn btn-outline"
        >Imprimir orçamento</a>
    </div>

    @if ($editable)
        <form wire:submit="save" class="mt-3 grid gap-5">
            <div class="sheet">
                @if ($rows === [])
                    <p class="blank">Nenhum item. Adicione a locação, um pacote ou um extra.</p>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($rows as $index => $row)
                            <li wire:key="row-{{ $index }}" class="grid grid-cols-[minmax(0,1fr)_minmax(9rem,2fr)] items-start gap-3 p-4 @3xl:grid-cols-[minmax(0,1fr)_6rem_10.5rem_auto_auto]">
                                <div class="col-span-2 @3xl:col-span-1">
                                    <x-forms.input wire:model="rows.{{ $index }}.description" label="Descrição" maxlength="255" required />
                                </div>

                                @if ($row['perGuest'])
                                    <p class="self-center text-sm text-ink-2 tabular-nums">{{ (int) $guests }} pessoas</p>
                                @else
                                    <x-forms.input wire:model="rows.{{ $index }}.quantity" label="Quantidade" type="number" min="1" required />
                                @endif

                                <x-money-input wire:model="rows.{{ $index }}.unitPrice" label="Preço" required />

                                <div class="col-span-2 flex items-center justify-between gap-3 @3xl:contents">
                                    <div class="@3xl:pt-6">
                                        <x-forms.checkbox wire:model.live="rows.{{ $index }}.perGuest" label="Por convidado" />
                                    </div>

                                    <div class="justify-self-end @3xl:pt-6">
                                        <x-forms.button variant="ghost" wire:click="removeRow({{ $index }})" aria-label="Remover item {{ $index + 1 }}">Remover</x-forms.button>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <div class="flex flex-wrap items-end gap-2 border-t border-line p-4">
                    <x-forms.button variant="outline" wire:click="addRent">Adicionar locação</x-forms.button>
                    <x-forms.button variant="outline" wire:click="addExtra">Adicionar extra</x-forms.button>

                    @if ($packages->isNotEmpty())
                        <div class="flex flex-wrap items-end gap-2">
                            <x-forms.select wire:model="packageId" label="Pacote">
                                <option value="">Escolha</option>
                                @foreach ($packages as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </x-forms.select>
                            <x-forms.button variant="outline" wire:click="addPackage">Adicionar pacote</x-forms.button>
                        </div>
                    @endif
                </div>
            </div>

            <div class="grid gap-4 sheet p-5 @xl:grid-cols-2">
                <div class="@xl:col-span-2">
                    <x-forms.input wire:model="title" label="Título" required maxlength="120" />
                </div>
                <x-forms.input wire:model="guests" label="Convidados" type="number" min="1" required />
                <x-money-input wire:model="discount" label="Desconto" />
                <x-forms.input wire:model="validUntil" label="Orçamento válido até" type="date" />
                <div class="@xl:col-span-2">
                    <x-forms.textarea wire:model="notes" label="Observações" maxlength="5000" />
                </div>
            </div>

            @error('rows')
                <p class="text-sm text-danger">{{ $message }}</p>
            @enderror

            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-ink-2">Total salvo: <strong class="text-lg text-ink tabular-nums">{{ $total }}</strong>. Muda quando você salvar.</p>
                <x-forms.button type="submit" wire:loading.attr="disabled" wire:target="save">Salvar orçamento</x-forms.button>
            </div>
        </form>
    @else
        <p class="mt-2 text-sm text-ink-2">Festa em "{{ $statusLabel }}": itens e valores não mudam mais.</p>

        <div class="mt-3 sheet">
            <ul class="divide-y divide-line">
                @foreach ($lines as $line)
                    <li wire:key="line-{{ $line['id'] }}" class="grid grid-cols-[minmax(0,1fr)_auto] items-baseline gap-4 px-4 py-3 text-sm">
                        <span class="min-w-0 break-words"><strong>{{ $line['description'] }}</strong> <span class="inline-block text-ink-2 tabular-nums">{{ $line['detail'] }}</span></span>
                        <span class="tabular-nums">{{ $line['subtotal'] }}</span>
                    </li>
                @endforeach
            </ul>

            <dl class="grid grid-cols-[1fr_auto] gap-1 border-t border-line px-4 py-3 text-sm">
                <dt class="text-ink-2">Desconto</dt>
                <dd class="text-end tabular-nums">{{ $discountLabel }}</dd>
                <dt class="font-semibold">Total</dt>
                <dd class="text-end text-lg font-semibold tabular-nums">{{ $total }}</dd>
            </dl>
        </div>
    @endif
</div>
