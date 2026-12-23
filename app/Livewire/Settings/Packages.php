<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Concerns\ParsesMoney;
use App\Concerns\RunsActions;
use App\Domain\Money;
use App\Models\Package;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class Packages extends Component
{
    use ParsesMoney;
    use RunsActions;

    #[Locked]
    public ?int $editingId = null;

    public string $name = '';

    public string $description = '';

    public string $price = '';

    public bool $perGuest = false;

    public function boot(): void
    {
        Gate::authorize('manage-settings');
    }

    public function edit(int $packageId): void
    {
        $package = Package::query()->findOrFail($packageId);

        $this->editingId = $package->id;
        $this->name = (string) $package->name;
        $this->description = (string) $package->description;
        $this->price = $this->moneyInput($package->price_cents);
        $this->perGuest = $package->per_guest;
        $this->resetValidation();
        $this->js("document.getElementById('package-name').focus()");
    }

    public function cancel(): void
    {
        $this->reset('editingId', 'name', 'description', 'price', 'perGuest');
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
                'description' => ['nullable', 'string', 'max:2000'],
                'price' => ['required', 'string'],
                'perGuest' => ['boolean'],
            ],
            attributes: ['name' => 'nome', 'description' => 'descrição', 'price' => 'preço'],
        );

        $data = [
            'name' => mb_trim($this->name),
            'description' => mb_trim($this->description) ?: null,
            'price_cents' => $this->cents($this->price, 'price'),
            'per_guest' => $this->perGuest,
        ];

        $saved = $this->runAction(function () use ($data): void {
            if (is_null($this->editingId)) {
                Package::query()->create($data);

                return;
            }

            Package::query()->findOrFail($this->editingId)->update($data);
        });

        if (! $saved) {
            return;
        }

        $this->cancel();
        $this->dispatch('toast', variant: 'success', text: 'Pacote salvo.');
    }

    public function setActive(int $packageId, bool $active): void
    {
        $this->runAction(function () use ($packageId, $active): void {
            Package::query()->findOrFail($packageId)->update(['active' => $active]);
        });
    }

    public function render(): View
    {
        $packages = [];

        foreach (Package::query()->orderByDesc('active')->orderBy('name')->get() as $package) {
            $packages[] = [
                'id' => $package->id,
                'name' => $package->name,
                'detail' => Money::format($package->price_cents).($package->per_guest ? ' por convidado' : ' por unidade'),
                'description' => $package->description,
                'active' => $package->active,
            ];
        }

        return view('livewire.settings.packages', ['packages' => $packages]);
    }
}
