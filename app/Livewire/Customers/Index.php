<?php

declare(strict_types=1);

namespace App\Livewire\Customers;

use App\Concerns\RunsActions;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

final class Index extends Component
{
    use RunsActions;
    use WithPagination;

    #[Url(as: 'busca')]
    public string $search = '';

    #[Locked]
    public ?int $editingId = null;

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $document = '';

    public string $notes = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function edit(int $customerId): void
    {
        $customer = Customer::query()->findOrFail($customerId);

        $this->editingId = $customer->id;
        $this->name = (string) $customer->name;
        $this->phone = (string) $customer->phone;
        $this->email = (string) $customer->email;
        $this->document = (string) $customer->document;
        $this->notes = (string) $customer->notes;
        $this->resetValidation();
        $this->js("document.getElementById('customer-name').focus()");
    }

    public function cancel(): void
    {
        $this->reset('editingId', 'name', 'phone', 'email', 'document', 'notes');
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
                'phone' => ['nullable', 'string', 'max:40'],
                'email' => ['nullable', 'email', 'max:255'],
                'document' => ['nullable', 'string', 'max:40'],
                'notes' => ['nullable', 'string', 'max:5000'],
            ],
            attributes: ['name' => 'nome', 'phone' => 'telefone', 'email' => 'e-mail', 'document' => 'documento', 'notes' => 'observações'],
        );

        $data = [
            'name' => mb_trim($this->name),
            'phone' => mb_trim($this->phone) ?: null,
            'email' => mb_trim($this->email) ?: null,
            'document' => mb_trim($this->document) ?: null,
            'notes' => mb_trim($this->notes) ?: null,
        ];

        $saved = $this->runAction(function () use ($data): void {
            if (is_null($this->editingId)) {
                Customer::query()->create($data);

                return;
            }

            Customer::query()->findOrFail($this->editingId)->update($data);
        });

        if (! $saved) {
            return;
        }

        $this->cancel();
        $this->dispatch('toast', variant: 'success', text: 'Cliente salvo.');
    }

    public function render(): View
    {
        $term = '%'.mb_trim($this->search).'%';

        return view('livewire.customers.index', [
            'customers' => Customer::query()
                ->when(mb_trim($this->search) !== '', fn (Builder $query): Builder => $query->where(
                    fn (Builder $inner): Builder => $inner->whereLike('name', $term)->orWhereLike('phone', $term)->orWhereLike('email', $term),
                ))
                ->orderBy('name')
                ->paginate(20),
        ]);
    }
}
