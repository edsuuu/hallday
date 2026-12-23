<?php

declare(strict_types=1);

namespace App\Livewire\Tasks;

use App\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\View\View;
use Livewire\Component;

final class Index extends Component
{
    public function render(): View
    {
        $today = CarbonImmutable::today();
        $overdue = [];
        $upcoming = [];

        $tasks = Task::query()->pending()
            ->with(['party', 'assignee'])
            ->where('due_date', '<=', $today->addDays(7))
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();

        foreach ($tasks as $task) {
            $row = [
                'id' => $task->id,
                'title' => $task->title,
                'party' => $task->party->title,
                'day' => $task->due_date->format('d'),
                'month' => $task->due_date->translatedFormat('M Y'),
                'assignee' => match (true) {
                    is_null($task->assignee) => 'Sem responsável',
                    $task->assignee->active => $task->assignee->name,
                    default => $task->assignee->name.' (desativado)',
                },
                'url' => route('parties.show', ['party' => $task->party_id, 'aba' => 'tasks']),
            ];

            if ($task->due_date->lessThan($today)) {
                $overdue[] = $row;

                continue;
            }

            $upcoming[] = $row;
        }

        return view('livewire.tasks.index', ['overdue' => $overdue, 'upcoming' => $upcoming]);
    }
}
