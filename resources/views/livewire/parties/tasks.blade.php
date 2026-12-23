<div class="@container">
    <h2 class="section-title">Tarefas</h2>

    @if ($changeable)
        <form wire:submit="add" class="mt-3 grid items-end gap-3 sheet p-4 @2xl:grid-cols-[minmax(0,1fr)_10rem_12rem_auto]">
            <x-forms.input wire:model="title" label="Nova tarefa" required maxlength="255" />
            <x-forms.input wire:model="dueDate" label="Prazo" type="date" min="{{ $today }}" required />
            <x-forms.select wire:model="assigneeId" label="Responsável">
                <option value="">Sem responsável</option>
                @foreach ($assignees as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </x-forms.select>
            <x-forms.button type="submit" wire:loading.attr="disabled" wire:target="add">Adicionar</x-forms.button>
        </form>
    @else
        <p class="mt-1 text-sm text-ink-2">A festa foi cancelada: as tarefas ficam só para consulta.</p>
    @endif

    @if ($rows === [])
        <p class="blank mt-4">
            Nenhuma tarefa.
            @if ($changeable)
                As do modelo entram quando a festa é confirmada; você pode adicionar outras agora.
            @endif
        </p>
    @else
        <p class="mt-4 text-sm text-ink-2 tabular-nums">Por fazer: {{ $pendingCount }} de {{ count($rows) }}</p>

        <ul class="mt-2 divide-y divide-line sheet" wire:loading.class="opacity-60">
            @foreach ($rows as $row)
                <li wire:key="task-{{ $row['id'] }}" class="grid items-center gap-x-4 gap-y-2 p-4 @2xl:grid-cols-[minmax(0,1fr)_16rem_7rem]">
                    <div class="min-w-0 break-words">
                        <p @class(['font-semibold', 'text-ink-2 line-through' => $row['doneText'] !== ''])>{{ $row['title'] }}</p>
                        <p @class(['text-sm tabular-nums', 'font-medium text-danger' => $row['overdue'], 'text-ink-2' => ! $row['overdue']])>
                            @if ($row['doneText'] !== '')
                                {{ $row['doneText'] }}
                            @elseif ($row['overdue'])
                                Atrasada, era para {{ $row['dueDate'] }}
                            @else
                                Prazo {{ $row['dueDate'] }}
                            @endif
                        </p>
                    </div>

                    <div wire:key="assignee-{{ $row['id'] }}-{{ $row['assigneeId'] }}-{{ $refusedAssignments }}">
                        <x-forms.select id="assignee-{{ $row['id'] }}" aria-label="Responsável por {{ $row['title'] }}" wire:change="assign({{ $row['id'] }}, $event.target.value)" :disabled="! $changeable">
                            <option value="">Sem responsável</option>
                            @if (! is_null($row['inactiveAssignee']))
                                <option value="{{ $row['assigneeId'] }}" selected disabled>{{ $row['inactiveAssignee'] }} (desativado)</option>
                            @endif
                            @foreach ($assignees as $id => $name)
                                <option value="{{ $id }}" @selected($row['assigneeId'] === $id)>{{ $name }}</option>
                            @endforeach
                        </x-forms.select>
                    </div>

                    <div class="flex justify-end">
                        @if (! $changeable)
                        @elseif ($row['doneText'] === '')
                            <x-forms.button variant="outline" wire:click="complete({{ $row['id'] }})" wire:loading.attr="disabled" aria-label="Concluir {{ $row['title'] }}">Concluir</x-forms.button>
                        @else
                            <x-forms.button variant="ghost" wire:click="reopen({{ $row['id'] }})" wire:loading.attr="disabled" aria-label="Reabrir {{ $row['title'] }}">Reabrir</x-forms.button>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>
