<?php

declare(strict_types=1);

namespace App\Livewire\Parties;

use App\Actions\Parties\UpdateQuote;
use App\Concerns\ParsesMoney;
use App\Concerns\RunsActions;
use App\Domain\Money;
use App\Models\Package;
use App\Models\Party;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

final class Items extends Component
{
    use ParsesMoney;
    use RunsActions;

    #[Locked]
    public int $partyId;

    #[Locked]
    public string $seen = '';

    public string $title = '';

    public string $guests = '';

    public string $discount = '';

    public string $validUntil = '';

    public string $notes = '';

    public string $packageId = '';

    /** @var list<array{description: string, quantity: string, unitPrice: string, perGuest: bool}> */
    public array $rows = [];

    public function mount(): void
    {
        $this->fillForm($this->party());
    }

    public function addRent(): void
    {
        $space = $this->party()->space;

        $this->addRow('Locação: '.$space->name, $this->moneyInput($space->base_price_cents));
    }

    public function addPackage(): void
    {
        if ($this->packageId === '') {
            return;
        }

        $package = Package::query()->where('active', true)->findOrFail((int) $this->packageId);

        $this->addRow($package->name, $this->moneyInput($package->price_cents), $package->per_guest);
        $this->packageId = '';
    }

    public function addExtra(): void
    {
        $this->addRow('', '');
    }

    public function removeRow(int $index): void
    {
        array_splice($this->rows, $index, 1);
        $this->resetValidation();
    }

    /**
     * @throws ValidationException
     */
    public function save(UpdateQuote $updateQuote): void
    {
        $this->validate();

        $items = [];

        foreach ($this->rows as $index => $row) {
            $items[] = [
                'description' => mb_trim($row['description']),
                'quantity' => $row['perGuest'] ? 1 : (int) $row['quantity'],
                'unit_price_cents' => $this->cents($row['unitPrice'], sprintf('rows.%d.unitPrice', $index)),
                'per_guest' => $row['perGuest'],
            ];
        }

        $data = [
            'title' => mb_trim($this->title),
            'guests' => (int) $this->guests,
            'discount_cents' => mb_trim($this->discount) === '' ? 0 : $this->cents($this->discount, 'discount'),
            'quote_valid_until' => $this->validUntil === '' ? null : $this->validUntil,
            'notes' => mb_trim($this->notes) ?: null,
            'items' => $items,
        ];

        /** @var User $user */
        $user = Auth::user();

        $saved = $this->runAction(function () use ($updateQuote, $user, $data): void {
            try {
                $updateQuote->handle($this->party(), $user, $data, $this->seen);
            } catch (ValidationException $validationException) {
                throw ValidationException::withMessages([
                    'discount' => $validationException->errors()['discount_cents'] ?? $validationException->getMessage(),
                ]);
            }
        });

        // A ficha em volta mostra total e situação; recarrega mesmo na recusa, que vem de outra aba.
        $this->js('$wire.$parent?.$refresh()');

        if (! $saved) {
            return;
        }

        $this->fillForm($this->party());
        $this->dispatch('party-updated');
        $this->dispatch('toast', variant: 'success', text: 'Orçamento salvo.');
    }

    #[On('party-updated')]
    public function render(): View
    {
        $party = $this->party();
        $lines = [];

        foreach ($party->items as $item) {
            $lines[] = [
                'id' => $item->id,
                'description' => $item->description,
                'detail' => sprintf('%d x %s', $item->per_guest ? $party->guests : $item->quantity, Money::format($item->unit_price_cents)),
                'subtotal' => Money::format($item->subtotalCents($party->guests)),
            ];
        }

        return view('livewire.parties.items', [
            'editable' => $party->status->isEditable(),
            'statusLabel' => $party->status->label(),
            'lines' => $lines,
            'discountLabel' => Money::format($party->discount_cents),
            'total' => Money::format($party->totalCents()),
            'packages' => Package::query()->where('active', true)->orderBy('name')->pluck('name', 'id'),
            'printUrl' => route('parties.print-quote', $party->id),
        ]);
    }

    /**
     * @return array<string, list<string>>
     */
    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'guests' => ['required', 'integer', 'between:1,100000'],
            'validUntil' => ['nullable', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'rows' => ['array', 'max:200'],
            'rows.*.description' => ['required', 'string', 'max:255'],
            'rows.*.quantity' => ['exclude_if:rows.*.perGuest,true', 'required', 'integer', 'between:1,100000'],
            'rows.*.unitPrice' => ['required', 'string'],
            'rows.*.perGuest' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'title' => 'título',
            'guests' => 'convidados',
            'validUntil' => 'validade',
            'notes' => 'observações',
            'rows' => 'itens',
            'rows.*.description' => 'descrição',
            'rows.*.quantity' => 'quantidade',
            'rows.*.unitPrice' => 'preço',
        ];
    }

    private function party(): Party
    {
        return Party::with(['space', 'items'])->findOrFail($this->partyId);
    }

    private function fillForm(Party $party): void
    {
        $this->seen = UpdateQuote::fingerprint($party);
        $this->title = $party->title;
        $this->guests = (string) $party->guests;
        $this->discount = $party->discount_cents === 0 ? '' : $this->moneyInput($party->discount_cents);
        $this->validUntil = $party->quote_valid_until?->format('Y-m-d') ?? '';
        $this->notes = (string) $party->notes;
        $this->rows = [];

        foreach ($party->items as $item) {
            $this->addRow($item->description, $this->moneyInput($item->unit_price_cents), $item->per_guest, $item->quantity);
        }
    }

    private function addRow(string $description, string $unitPrice, bool $perGuest = false, int $quantity = 1): void
    {
        $this->rows[] = ['description' => $description, 'quantity' => (string) $quantity, 'unitPrice' => $unitPrice, 'perGuest' => $perGuest];
    }
}
