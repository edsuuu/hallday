<?php

declare(strict_types=1);

namespace App\Actions\Tasks;

use App\Models\Party;
use App\Models\TaskTemplate;
use Carbon\CarbonImmutable;

final class GenerateTasksFromTemplates
{
    /**
     * Prazo: data da festa menos os dias do modelo, nunca antes de hoje. Roda
     * dentro da transação de ConfirmParty, que só acontece uma vez por festa.
     */
    public function handle(Party $party): void
    {
        $today = CarbonImmutable::today();

        foreach (TaskTemplate::query()->where('active', true)->orderByDesc('days_before')->orderBy('id')->get() as $template) {
            $due = $party->starts_at->startOfDay()->subDays($template->days_before);

            $party->tasks()->create([
                'title' => $template->title,
                'due_date' => $due->max($today),
            ]);
        }
    }
}
