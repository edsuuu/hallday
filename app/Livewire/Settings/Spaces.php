<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Concerns\ParsesMoney;
use App\Concerns\RunsActions;
use App\Domain\Money;
use App\Models\Space;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class Spaces extends Component
{
    use ParsesMoney;
    use RunsActions;

    #[Locked]
    public ?int $editingId = null;

    public string $name = '';

    public string $capacity = '';

    public string $price = '';

    public function boot(): void
    {
        Gate::authorize('manage-settings');
    }

    public function edit(int $spaceId): void
    {
        $space = Space::query()->findOrFail($spaceId);

        $this->editingId = $space->id;
        $this->name = $space->name;
        $this->capacity = (string) $space->capacity;
        $this->price = $this->moneyInput($space->base_price_cents);
        $this->resetValidation();
        $this->js("document.getElementById('space-name').focus()");
    }

    public function cancel(): void
    {
        $this->reset('editingId', 'name', 'capacity', 'price');
        $this->resetValidation();
    }

    /**
     * @throws ValidationException
     */
    public function save(): void
    {
        $this->validate(
            [
                'name' => ['required', 'string', 'max:120'],
                'capacity' => ['required', 'integer', 'between:1,100000'],
                'price' => ['required', 'string'],
            ],
            attributes: ['name' => 'nome', 'capacity' => 'capacidade', 'price' => 'preço da locação'],
        );

        $data = [
            'name' => mb_trim($this->name),
            'capacity' => (int) $this->capacity,
            'base_price_cents' => $this->cents($this->price, 'price'),
        ];

        $saved = $this->runAction(function () use ($data): void {
            if (is_null($this->editingId)) {
                Space::query()->create($data);

                return;
            }

            Space::query()->findOrFail($this->editingId)->update($data);
        });

        if (! $saved) {
            return;
        }

        $this->cancel();
        $this->dispatch('toast', variant: 'success', text: 'Espaço salvo.');
    }

    /**
     * Espaço nunca é apagado: as festas dele continuam, só não entram orçamentos novos.
     */
    public function setActive(int $spaceId, bool $active): void
    {
        $this->runAction(function () use ($spaceId, $active): void {
            Space::query()->findOrFail($spaceId)->update(['active' => $active]);
        });
    }

    public function render(): View
    {
        $spaces = [];

        foreach (Space::query()->orderByDesc('active')->orderBy('name')->get() as $space) {
            $spaces[] = [
                'id' => $space->id,
                'name' => $space->name,
                'detail' => sprintf('Até %d pessoas, locação %s', $space->capacity, Money::format($space->base_price_cents)),
                'active' => $space->active,
            ];
        }

        return view('livewire.settings.spaces', ['spaces' => $spaces]);
    }
}
