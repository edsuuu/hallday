<div class="max-w-6xl" wire:ignore.self data-status="{{ $party->status->value }}">
    <header class="flex flex-wrap items-end justify-between gap-x-4 gap-y-4 lg:flex-nowrap lg:gap-x-8">
        <div class="flex items-end gap-3 md:gap-4">
            <span class="folio" aria-hidden="true">{{ $party->starts_at->format('d') }}</span>
            <p class="text-sm leading-snug whitespace-nowrap" aria-hidden="true">
                <strong class="block text-base">{{ $party->starts_at->translatedFormat('l') }}</strong>
                {{ $party->starts_at->translatedFormat('F \d\e Y') }}
            </p>
        </div>

        <div class="min-w-0 max-lg:order-last max-lg:w-full lg:grow">
            <h1 class="page-title">{{ $party->title }}</h1>
            <p class="mt-1.5 break-words text-ink-2">{{ $party->customer->name }}</p>
        </div>

        <p class="shrink-0 px-2 py-2 lg:self-center" wire:key="stamp-{{ $party->status->value }}">
            <span class="sr-only">Situação:</span>
            <x-stamp :status="$party->status" />
        </p>
    </header>

    <dl class="mt-6 flex flex-wrap border-y-2 border-ink">
        @foreach ($facts as $label => $value)
            <div class="w-1/2 border-line py-3 pe-2 md:pe-6 max-md:first:w-full md:w-1/3 lg:w-auto lg:grow lg:not-first:border-s lg:not-first:ps-6">
                <dt class="text-sm text-ink-2">{{ $label }}</dt>
                <dd class="font-semibold break-words tabular-nums">{{ $value }}</dd>
            </div>
        @endforeach
        @if (! is_null($party->cancel_reason))
            <div class="w-full border-t border-line py-3">
                <dt class="text-sm text-ink-2">Motivo do cancelamento</dt>
                <dd class="font-semibold break-words">{{ $party->cancel_reason }}</dd>
            </div>
        @endif
    </dl>

    <div class="mt-4 flex flex-wrap gap-2">
        @if ($canHold)
            <x-forms.button x-data x-on:click="document.getElementById('hold-dialog').showModal()">Reservar</x-forms.button>
        @endif

        @if ($canComplete)
            <x-forms.button x-data x-on:click="document.getElementById('complete-dialog').showModal()">Marcar como realizada</x-forms.button>
        @endif

        @if ($canReschedule)
            <x-forms.button variant="outline" x-data x-on:click="$wire.fillRescheduleForm().then(() => document.getElementById('reschedule-dialog').showModal())">Remarcar</x-forms.button>
        @endif

        @if ($canRelease)
            <x-forms.button variant="outline" x-data x-on:click="document.getElementById('release-dialog').showModal()">Liberar data</x-forms.button>
        @endif

        @if ($canCancel)
            <x-forms.button variant="ghost" x-data x-on:click="document.getElementById('cancel-dialog').showModal()">Cancelar festa</x-forms.button>
        @endif
    </div>

    <nav aria-label="Partes da festa" class="tabs mt-8">
        @foreach ($tabs as $key => $label)
            <button
                type="button"
                wire:click="openTab('{{ $key }}')"
                @if ($currentTab === $key) aria-current="true" @endif
                class="tab"
            >{{ $label }}</button>
        @endforeach
    </nav>

    <div class="mt-6">
        @switch($currentTab)
            @case('items')
                <livewire:parties.items :$partyId :key="'items-'.$partyId" />
                @break
            @case('contract')
                <livewire:parties.contract-panel :$partyId :key="'contract-'.$partyId" />
                @break
            @case('installments')
                <livewire:parties.installments :$partyId :key="'installments-'.$partyId" />
                @break
            @case('tasks')
                <livewire:parties.tasks :$partyId :key="'tasks-'.$partyId" />
                @break
            @case('history')
                <livewire:parties.history :$partyId :key="'history-'.$partyId" />
                @break
        @endswitch
    </div>

    <x-dialog id="hold-dialog" title="Reservar a data">
        <form wire:submit="hold" class="grid gap-5">
            <p class="text-sm text-ink-2">{{ $party->space->name }}, {{ $period }}. Ninguém mais reserva este horário enquanto a pré-reserva existir.</p>

            <x-forms.input wire:model="holdUntil" label="Válida até" type="date" />

            <div class="flex justify-end gap-2">
                <x-forms.button variant="ghost" x-on:click="$el.closest('dialog').close()">Voltar</x-forms.button>
                <x-forms.button type="submit" wire:loading.attr="disabled">Reservar</x-forms.button>
            </div>
        </form>
    </x-dialog>

    <x-dialog id="release-dialog" title="Liberar a data?">
        <form wire:submit="release" class="grid gap-5">
            <p class="text-sm text-ink-2">A festa volta a ser orçamento e outra pessoa pode reservar este horário.</p>

            <div class="flex justify-end gap-2">
                <x-forms.button variant="ghost" x-on:click="$el.closest('dialog').close()">Voltar</x-forms.button>
                <x-forms.button type="submit" variant="danger" wire:loading.attr="disabled">Liberar data</x-forms.button>
            </div>
        </form>
    </x-dialog>

    @if ($canReschedule)
        <x-dialog id="reschedule-dialog" title="Remarcar">
            <form wire:submit="reschedule" class="grid gap-5">
                <p class="text-sm text-ink-2">Itens e valores não mudam. Se trocar de espaço, confira a locação na aba Itens.</p>

                @error('period')
                    <p role="alert" class="notice notice-danger">{{ $message }}</p>
                @enderror

                <x-forms.select wire:model="spaceId" label="Espaço" required>
                    @foreach ($spaces as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </x-forms.select>

                <div class="grid grid-cols-[minmax(0,1fr)_7rem] gap-3 max-[22rem]:grid-cols-1">
                    <x-forms.input wire:model="startsOn" label="Data de início" type="date" required />
                    <x-forms.input wire:model="startsAt" label="Hora de início" type="time" step="1800" required />
                    <x-forms.input wire:model="endsOn" label="Data do fim" type="date" required />
                    <x-forms.input wire:model="endsAt" label="Hora do fim" type="time" step="1800" required />
                </div>

                <div class="flex justify-end gap-2">
                    <x-forms.button variant="ghost" x-on:click="$el.closest('dialog').close()">Voltar</x-forms.button>
                    <x-forms.button type="submit" wire:loading.attr="disabled">Remarcar</x-forms.button>
                </div>
            </form>
        </x-dialog>
    @endif

    @if ($canCancel)
        <x-dialog id="cancel-dialog" title="Cancelar a festa?">
            <form wire:submit="cancel" class="grid gap-5">
                <p class="text-sm text-ink-2">O horário fica livre e as parcelas em aberto são canceladas. As pagas continuam no histórico. Não dá para desfazer.</p>

                <x-forms.textarea wire:model="cancelReason" label="Motivo" rows="3" maxlength="500" required />

                <div class="flex justify-end gap-2">
                    <x-forms.button variant="ghost" x-on:click="$el.closest('dialog').close()">Voltar</x-forms.button>
                    <x-forms.button type="submit" variant="danger" wire:loading.attr="disabled">Cancelar festa</x-forms.button>
                </div>
            </form>
        </x-dialog>
    @endif

    @if ($canComplete)
        <x-dialog id="complete-dialog" title="Marcar como realizada?">
            <form wire:submit="complete" class="grid gap-5">
                <p class="text-sm text-ink-2">A festa passa para Realizada e não muda mais de situação.</p>

                <div class="flex justify-end gap-2">
                    <x-forms.button variant="ghost" x-on:click="$el.closest('dialog').close()">Voltar</x-forms.button>
                    <x-forms.button type="submit" wire:loading.attr="disabled">Marcar como realizada</x-forms.button>
                </div>
            </form>
        </x-dialog>
    @endif
</div>
