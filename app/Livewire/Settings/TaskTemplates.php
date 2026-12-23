<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Concerns\RunsActions;
use App\Models\TaskTemplate;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class TaskTemplates extends Component
{
    use RunsActions;

    #[Locked]
    public ?int $editingId = null;

    public string $title = '';

    public string $daysBefore = '';

    public function boot(): void
    {
        Gate::authorize('manage-settings');
    }

    public function edit(int $templateId): void
    {
        $template = TaskTemplate::query()->findOrFail($templateId);

        $this->editingId = $template->id;
        $this->title = $template->title;
        $this->daysBefore = (string) $template->days_before;
        $this->resetValidation();
        $this->js("document.getElementById('template-title').focus()");
    }

    public function cancel(): void
    {
        $this->reset('editingId', 'title', 'daysBefore');
        $this->resetValidation();
    }

    /**
     * @throws ValidationException
     */
    public function save(): void
    {
        $this->validate(
            [
                'title' => ['required', 'string', 'max:255'],
                'daysBefore' => ['required', 'integer', 'between:0,365'],
            ],
            attributes: ['title' => 'tarefa', 'daysBefore' => 'dias antes'],
        );

        $data = ['title' => mb_trim($this->title), 'days_before' => (int) $this->daysBefore];

        $saved = $this->runAction(function () use ($data): void {
            if (is_null($this->editingId)) {
                TaskTemplate::query()->create($data);

                return;
            }

            TaskTemplate::query()->findOrFail($this->editingId)->update($data);
        });

        if (! $saved) {
            return;
        }

        $this->cancel();
        $this->dispatch('toast', variant: 'success', text: 'Modelo salvo.');
    }

    /**
     * Vale só para as próximas confirmações: as tarefas já criadas são cópias.
     */
    public function setActive(int $templateId, bool $active): void
    {
        $this->runAction(function () use ($templateId, $active): void {
            TaskTemplate::query()->findOrFail($templateId)->update(['active' => $active]);
        });
    }

    public function render(): View
    {
        $templates = [];

        foreach (TaskTemplate::query()->orderByDesc('active')->orderByDesc('days_before')->orderBy('title')->get() as $template) {
            $templates[] = [
                'id' => $template->id,
                'title' => $template->title,
                'when' => match ($template->days_before) {
                    0 => 'No dia da festa',
                    1 => '1 dia antes',
                    default => $template->days_before.' dias antes',
                },
                'active' => $template->active,
            ];
        }

        return view('livewire.settings.task-templates', ['templates' => $templates]);
    }
}
