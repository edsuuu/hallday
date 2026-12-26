<?php

declare(strict_types=1);

namespace App\Actions\Parties;

use App\Concerns\WritesQuote;
use App\Domain\Exceptions\InvalidPeriod;
use App\Domain\PartyStatus;
use App\Domain\SlotRange;
use App\Models\Party;
use App\Models\PartyLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class CreateQuote
{
    use WritesQuote;

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws InvalidPeriod
     * @throws ValidationException
     */
    public function handle(User $actor, array $data): Party
    {
        $quote = $this->validate($data);
        $startsAt = $this->localTime($quote['starts_at']);
        $endsAt = $this->localTime($quote['ends_at']);

        SlotRange::slots($startsAt, $endsAt);

        if (Gate::forUser($actor)->denies('book-date', $startsAt)) {
            throw InvalidPeriod::alreadyPassed($startsAt);
        }

        return DB::transaction(function () use ($actor, $quote, $startsAt, $endsAt): Party {
            $party = Party::query()->create([
                'customer_id' => $quote['customer_id'],
                'space_id' => $quote['space_id'],
                'title' => $quote['title'],
                'status' => PartyStatus::Quote,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'guests' => $quote['guests'],
                'discount_cents' => $quote['discount_cents'] ?? 0,
                'quote_valid_until' => $quote['quote_valid_until'] ?? null,
                'notes' => $quote['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            $this->addItems($party, $quote['items'] ?? []);
            $this->refuseNegativeTotal($party);

            PartyLog::record($party, $actor, 'quote_created', ['total_cents' => $party->totalCents()]);

            return $party;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{
     *     customer_id: int,
     *     space_id: int,
     *     title: string,
     *     starts_at: DateTimeInterface|string,
     *     ends_at: DateTimeInterface|string,
     *     guests: int,
     *     discount_cents?: int,
     *     quote_valid_until?: DateTimeInterface|string|null,
     *     notes?: string|null,
     *     items?: array<int, array{description: string, quantity?: int, unit_price_cents: int, per_guest?: bool}>
     * }
     *
     * @throws ValidationException
     */
    private function validate(array $data): array
    {
        /** @phpstan-ignore return.type */
        return Validator::make($data, [
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')],
            'space_id' => ['required', 'integer', Rule::exists('spaces', 'id')->where('active', true)],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date'],
            ...$this->quoteRules(),
        ], attributes: [
            'customer_id' => 'cliente',
            'space_id' => 'espaço',
            'starts_at' => 'início',
            'ends_at' => 'fim',
            ...$this->quoteAttributes(),
        ])->validate();
    }

    private function localTime(DateTimeInterface|string $value): CarbonImmutable
    {
        return CarbonImmutable::parse($value)->setTimezone(date_default_timezone_get());
    }
}
