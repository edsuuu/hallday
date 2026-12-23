<?php

declare(strict_types=1);

namespace App\Livewire\Parties;

use App\Concerns\RunsActions;
use App\Domain\PartyStatus;
use App\Models\Party;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

final class Tasks extends Component
{
    use RunsActions;

    #[Locked]
    public int $partyId;

    public string $title = '';

    public string $dueDate = '';

    public string $assigneeId = '';

    #[Locked]
    public int $refusedAssignments = 0;

    public function mount(): void
    {
        $this->dueDate = CarbonImmutable::today()->format('Y-m-d');
    }

    /**
     * Responsável recusado sai do formulário: a lista nova não o tem, e o
     * navegador já mostra "Sem responsável".
     *
     * @throws ValidationException
     */
    public function add(): void
    {
        try {
            $this->validate(
                [
                    'title' => ['required', 'string', 'max:255'],
                    'dueDate' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
                    'assigneeId' => ['nullable', 'integer', Rule::exists(User::class, 'id')->where('active', true)],
                ],
                attributes: ['title' => 'tarefa', 'dueDate' => 'prazo', 'assigneeId' => 'responsável'],
            );
        } catch (ValidationException $validationException) {
            if ($validationException->validator->errors()->has('assigneeId')) {
                $this->reset('assigneeId');
            }

            throw $validationException;
        }

        $added = $this->runAction(function (): void {
            $this->changeableParty()->tasks()->create([
                'title' => mb_trim($this->title),
                'due_date' => CarbonImmutable::parse($this->dueDate),
                'assignee_id' => $this->assigneeId === '' ? null : (int) $this->assigneeId,
            ]);
        });

        if (! $added) {
            return;
        }

        $this->reset('title', 'assigneeId');
        $this->dispatch('toast', variant: 'success', text: 'Tarefa adicionada.');
    }

    /**
     * O id e o responsável vêm do navegador: a tarefa tem de ser desta festa e a
     * pessoa tem de estar ativa. Vazio tira o responsável. A recusa muda a chave
     * do select, que é recriado: sem isso o navegador mantém a posição escolhida e
     * mostra quem não foi gravado.
     */
    public function assign(int $taskId, string $assigneeId): void
    {
        $assigned = $this->runAction(function () use ($taskId, $assigneeId): void {
            $assignee = null;

            if ($assigneeId !== '') {
                $assignee = User::query()->where('active', true)->find((int) $assigneeId)
                    ?? throw new DomainException('Essa pessoa foi desativada. Escolha outra.');
            }

            $this->task($taskId)->update(['assignee_id' => $assignee?->id]);
        });

        if (! $assigned) {
            $this->refusedAssignments++;
        }
    }

    /**
     * Concluir de novo, de uma aba velha, não troca quem concluiu.
     */
    public function complete(int $taskId): void
    {
        $this->runAction(function () use ($taskId): void {
            $task = $this->task($taskId);

            if (is_null($task->done_at)) {
                $task->update(['done_at' => CarbonImmutable::now(), 'done_by' => Auth::id()]);
            }
        });
    }

    public function reopen(int $taskId): void
    {
        $this->runAction(function () use ($taskId): void {
            $this->task($taskId)->update(['done_at' => null, 'done_by' => null]);
        });
    }

    #[On('party-updated')]
    public function render(): View
    {
        $today = CarbonImmutable::today();
        $assignees = User::query()->where('active', true)->orderBy('name')->pluck('name', 'id');
        $pending = [];
        $done = [];

        foreach (Task::with(['assignee', 'finisher'])->where('party_id', $this->partyId)->orderBy('due_date')->orderBy('id')->get() as $task) {
            $row = [
                'id' => $task->id,
                'title' => $task->title,
                'dueDate' => $task->due_date->format('d/m/Y'),
                'overdue' => is_null($task->done_at) && $task->due_date->lessThan($today),
                'assigneeId' => $task->assignee_id,
                'inactiveAssignee' => $task->assignee?->active === false ? $task->assignee->name : null,
                'doneText' => is_null($task->done_at)
                    ? ''
                    : sprintf('Concluída em %s por %s', $task->done_at->format('d/m/Y'), $task->finisher->name ?? 'Sistema'),
            ];

            if (is_null($task->done_at)) {
                $pending[] = $row;

                continue;
            }

            $done[] = $row;
        }

        return view('livewire.parties.tasks', [
            'rows' => [...$pending, ...$done],
            'pendingCount' => count($pending),
            'assignees' => $assignees,
            'changeable' => $this->party()->status !== PartyStatus::Cancelled,
            'today' => $today->format('Y-m-d'),
        ]);
    }

    private function party(): Party
    {
        return Party::query()->findOrFail($this->partyId);
    }

    /**
     * @throws DomainException
     */
    private function changeableParty(): Party
    {
        $party = $this->party();

        if ($party->status === PartyStatus::Cancelled) {
            throw new DomainException('A festa foi cancelada e as tarefas não mudam mais.');
        }

        return $party;
    }

    /**
     * @throws DomainException
     */
    private function task(int $taskId): Task
    {
        return $this->changeableParty()->tasks()->find($taskId)
            ?? throw new DomainException('Esta tarefa não é desta festa.');
    }
}
