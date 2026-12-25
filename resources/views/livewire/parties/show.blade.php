<div wire:ignore.self data-status="{{ $party->status->value }}">
    <header>
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="flex items-end gap-4" aria-hidden="true">
                <span class="folio">{{ $party->starts_at->format('j') }}</span>
                <p class="leading-snug">
                    <strong class="block first-letter:uppercase">{{ $party->starts_at->translatedFormat('l') }}</strong>
                    <span class="text-sm text-ink-2">{{ $party->starts_at->translatedFormat('F \d\e Y') }}</span>
                </p>
            </div>

            <p class="px-2 py-1" wire:key="stamp-{{ $party->status->value }}">
                <span class="sr-only">Situação:</span>
                <x-stamp :status="$party->status" />
            </p>
        </div>

        <h1 class="page-title mt-6">{{ $party->title }}</h1>
        <p class="mt-1.5 break-words text-ink-2">{{ $party->customer->name }}</p>
    </header>

    <dl class="facts mt-5">
        @foreach ($facts as $label => $value)
            <div @class(['is-wide' => $loop->first])>
                <dt>{{ $label }}</dt>
                <dd>{{ $value }}</dd>
            </div>
        @endforeach
        @if (! is_null($party->cancel_reason))
            <div class="is-wide">
                <dt>Motivo do cancelamento</dt>
                <dd>{{ $party->cancel_reason }}</dd>
            </div>
        @endif
    </dl>

    <div class="mt-4 flex flex-wrap gap-2 [&>.btn-ghost:only-child]:-ml-2">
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
