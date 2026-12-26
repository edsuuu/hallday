<?php

declare(strict_types=1);

namespace App\Livewire\Parties;

use App\Actions\Parties\CreateQuote;
use App\Concerns\ParsesMoney;
use App\Concerns\RunsActions;
use App\Domain\Exceptions\InvalidPeriod;
use App\Models\Customer;
use App\Models\Space;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;

final class Create extends Component
{
    use ParsesMoney;
    use RunsActions;

    private const int CUSTOMER_LIMIT = 50;

    public string $customerSearch = '';

    public string $customerId = '';

    public bool $newCustomer = false;

    public string $customerName = '';

    public string $customerPhone = '';

    public string $customerEmail = '';

    public string $spaceId = '';

    public string $title = '';

    public string $startsOn = '';

    public string $startsAt = '';

    public string $endsOn = '';

    public string $endsAt = '';

    public string $guests = '';

    public string $discount = '';

    public string $validUntil = '';

    public function mount(): void
    {
        $this->validUntil = Date::today()->addDays(15)->format('Y-m-d');
    }

    /**
     * @throws ValidationException
     */
    public function save(CreateQuote $createQuote): void
    {
        $this->validate();

        /** @var User $user */
        $user = Auth::user();
        $space = Space::query()->where('active', true)->findOrFail((int) $this->spaceId);
        $partyId = null;

        $this->runAction(function () use ($createQuote, $user, $space, &$partyId): void {
            try {
                $discountCents = mb_trim($this->discount) === '' ? 0 : $this->cents($this->discount, 'discount_cents');

                // Na mesma transação para o cliente novo não sobrar quando o orçamento é recusado.
                $partyId = DB::transaction(fn (): int => $createQuote->handle($user, [
                    'customer_id' => $this->newCustomer ? $this->createCustomer()->id : (int) $this->customerId,
                    'space_id' => $space->id,
                    'title' => $this->title,
                    'starts_at' => $this->startsOn.' '.$this->startsAt,
                    'ends_at' => $this->endsOn.' '.$this->endsAt,
                    'guests' => (int) $this->guests,
                    'discount_cents' => $discountCents,
                    'quote_valid_until' => $this->validUntil === '' ? null : $this->validUntil,
                    'items' => [
                        ['description' => 'Locação: '.$space->name, 'unit_price_cents' => $space->base_price_cents],
                    ],
                ])->id);
            } catch (InvalidPeriod $invalidPeriod) {
                throw ValidationException::withMessages(['startsAt' => $invalidPeriod->getMessage()]);
            } catch (ValidationException $validationException) {
                throw ValidationException::withMessages([
                    'discount' => $validationException->errors()['discount_cents'] ?? $validationException->getMessage(),
                ]);
            }
        });

        if (! is_null($partyId)) {
            $this->redirectRoute('parties.show', ['party' => $partyId], navigate: true);
        }
    }

    public function render(): View
    {
        $search = mb_trim($this->customerSearch);
        $customers = Customer::query()
            ->when($search !== '', fn (Builder $query): Builder => $query->whereLike('name', '%'.$search.'%'))
            ->orderBy('name')
            ->limit(self::CUSTOMER_LIMIT)
            ->pluck('name', 'id');

        // Quem já foi escolhido continua na lista mesmo que a busca mude.
        if ($this->customerId !== '' && ! $customers->has((int) $this->customerId)) {
            $customers = $customers->union(Customer::query()->whereKey((int) $this->customerId)->pluck('name', 'id'));
        }

        return view('livewire.parties.create', [
            'customers' => $customers,
            'customersTruncated' => $customers->count() >= self::CUSTOMER_LIMIT,
            'spaces' => Space::query()->where('active', true)->orderBy('name')->pluck('name', 'id'),
            'availability' => $this->availability(),
        ]);
    }

    /**
     * @return array<string, list<string>>
     */
    protected function rules(): array
    {
        $customer = $this->newCustomer
            ? [
                'customerName' => ['required', 'string', 'max:120'],
                'customerPhone' => ['nullable', 'string', 'max:40'],
                'customerEmail' => ['nullable', 'email', 'max:255'],
            ]
            : ['customerId' => ['required', 'exists:customers,id']];

        return [
            ...$customer,
            'spaceId' => ['required', 'exists:spaces,id'],
            'title' => ['required', 'string', 'max:120'],
            'startsOn' => ['required', 'date_format:Y-m-d'],
            'startsAt' => ['required', 'date_format:H:i'],
            'endsOn' => ['required', 'date_format:Y-m-d'],
            'endsAt' => ['required', 'date_format:H:i'],
            'guests' => ['required', 'integer', 'between:1,100000'],
            'validUntil' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'customerId' => 'cliente',
            'customerName' => 'nome do cliente',
            'customerPhone' => 'telefone',
            'customerEmail' => 'e-mail',
            'spaceId' => 'espaço',
            'title' => 'título',
            'startsOn' => 'data de início',
            'startsAt' => 'hora de início',
            'endsOn' => 'data do fim',
            'endsAt' => 'hora do fim',
            'guests' => 'convidados',
            'validUntil' => 'validade do orçamento',
        ];
    }

    private function createCustomer(): Customer
    {
        return Customer::query()->create([
            'name' => mb_trim($this->customerName),
            'phone' => mb_trim($this->customerPhone) ?: null,
            'email' => mb_trim($this->customerEmail) ?: null,
        ]);
    }

    /**
     * Só aviso: quem garante a reserva é o índice único, na hora de reservar.
     *
     * @return array{free: bool, message: string}|null
     */
    private function availability(): ?array
    {
        $period = Validator::make(
            ['startsOn' => $this->startsOn, 'startsAt' => $this->startsAt, 'endsOn' => $this->endsOn, 'endsAt' => $this->endsAt],
            array_fill_keys(['startsOn', 'endsOn'], ['required', 'date_format:Y-m-d']) + array_fill_keys(['startsAt', 'endsAt'], ['required', 'date_format:H:i']),
        );

        if ($period->fails()) {
            return null;
        }

        $space = Space::query()->find((int) $this->spaceId);

        if (is_null($space)) {
            return null;
        }

        $startsAt = Date::parse($this->startsOn.' '.$this->startsAt);

        if (Gate::denies('book-date', $startsAt)) {
            return ['free' => false, 'message' => InvalidPeriod::alreadyPassed($startsAt)->getMessage()];
        }

        try {
            $conflict = $space->conflictingParty($startsAt, Date::parse($this->endsOn.' '.$this->endsAt));
        } catch (InvalidPeriod $invalidPeriod) {
            return ['free' => false, 'message' => $invalidPeriod->getMessage()];
        }

        if (is_null($conflict)) {
            return ['free' => true, 'message' => 'Livre neste horário. Orçamento não segura a data.'];
        }

        return ['free' => false, 'message' => sprintf(
            'Ocupado por "%s", de %s a %s.',
            $conflict->title,
            $conflict->starts_at->format('d/m/Y H:i'),
            $conflict->ends_at->format('d/m/Y H:i'),
        )];
    }
}
