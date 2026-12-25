<div>
    <h1 class="page-title">Modelos de tarefa</h1>
    <p class="mt-1 text-sm text-ink-2">Ao confirmar uma festa, cada modelo ativo vira uma tarefa com prazo contado da data dela. Mudar o modelo não altera tarefas já criadas.</p>

    <div class="mt-6 grid grid-cols-1 gap-8">
        <form wire:submit="save" class="grid items-end gap-4 sheet p-5 @lg:grid-cols-[minmax(0,1fr)_10rem]">
            <h2 class="section-title @lg:col-span-2">{{ is_null($editingId) ? 'Novo modelo' : 'Editar modelo' }}</h2>

            <x-forms.input wire:model="title" id="template-title" label="Tarefa" required maxlength="255" />
            <x-forms.input wire:model="daysBefore" label="Dias antes da festa" type="number" min="0" max="365" required />

            <div class="flex flex-wrap gap-2 @lg:col-span-2">
                <x-forms.button type="submit" wire:loading.attr="disabled" wire:target="save">Salvar modelo</x-forms.button>
                @if (! is_null($editingId))
                    <x-forms.button variant="ghost" wire:click="cancel">Cancelar edição</x-forms.button>
                @endif
            </div>
        </form>

        <div class="min-w-0 sheet">
            @if ($templates === [])
                <p class="blank">Nenhum modelo. Sem ele, a festa confirmada começa sem tarefas.</p>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($templates as $template)
                        <li wire:key="template-{{ $template['id'] }}" class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                            <span class="min-w-0 flex-1 basis-48 break-words">
                                <strong class="block">{{ $template['title'] }}</strong>
                                <span class="block text-sm text-ink-2 tabular-nums">{{ $template['when'] }}</span>
                                @if (! $template['active'])
                                    <span class="mt-1 inline-block badge is-open">Desativado</span>
                                @endif
                            </span>
                            <span class="flex gap-2">
                                <x-forms.button variant="outline" wire:click="edit({{ $template['id'] }})" aria-label="Editar {{ $template['title'] }}">Editar</x-forms.button>
                                <x-forms.button variant="ghost" wire:click="setActive({{ $template['id'] }}, {{ $template['active'] ? 'false' : 'true' }})" aria-label="{{ $template['active'] ? 'Desativar' : 'Reativar' }} {{ $template['title'] }}">{{ $template['active'] ? 'Desativar' : 'Reativar' }}</x-forms.button>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</div>
