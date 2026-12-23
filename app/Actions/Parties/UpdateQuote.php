<?php

declare(strict_types=1);

namespace App\Actions\Parties;

use App\Concerns\WritesQuote;
use App\Domain\Exceptions\InvalidTransition;
use App\Domain\Exceptions\StaleQuote;
use App\Models\Party;
use App\Models\PartyLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

final class UpdateQuote
{
    use WritesQuote;

    /**
     * Período e espaço ficam de fora: só RescheduleParty troca os slots junto.
     */
    private const array FIELDS = ['title', 'guests', 'discount_cents', 'quote_valid_until', 'notes', 'items'];

    /**
     * Marca do que uma aba leu. Vai pelo conteúdo: "updated_at" tem precisão de segundos
     * e trocar só os itens não toca a festa.
     */
    public static function fingerprint(Party $party): string
    {
        $items = [];

        foreach ($party->items as $item) {
            $items[] = [$item->description, $item->quantity, $item->unit_price_cents, $item->per_guest];
        }

        return hash('sha256', json_encode([
            $party->title,
            $party->guests,
            $party->discount_cents,
            $party->quote_valid_until?->format('Y-m-d'),
            $party->notes,
            $items,
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * Só as chaves presentes em $data mudam; "items", quando vem, substitui a lista inteira.
     * Com $seen (ver fingerprint), recusa se o orçamento mudou desde a leitura.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws InvalidArgumentException
     * @throws InvalidTransition
     * @throws StaleQuote
     * @throws ValidationException
     */
    public function handle(Party $party, User $actor, array $data, ?string $seen = null): Party
    {
        $unknown = array_diff(array_keys($data), self::FIELDS);

        if ($unknown !== []) {
            throw new InvalidArgumentException('Campo que o orçamento não altera: '.implode(', ', $unknown));
        }

        $quote = $this->validate($data);

        return DB::transaction(function () use ($party, $actor, $quote, $seen): Party {
            $fresh = Party::with('items')->findOrFail($party->id);

            if (! $fresh->status->isEditable()) {
                throw new InvalidTransition(sprintf('A festa está em "%s": itens e valores não mudam mais.', $fresh->status->label()));
            }

            if (! is_null($seen) && $seen !== self::fingerprint($fresh)) {
                throw StaleQuote::changedElsewhere();
            }

            $fields = $quote;
            unset($fields['items']);
            $fresh->update($fields);

            if (array_key_exists('items', $quote)) {
                $fresh->items()->delete();
                $this->addItems($fresh, $quote['items']);
            }

            $this->refuseNegativeTotal($fresh);

            PartyLog::record($fresh, $actor, 'quote_updated', ['total_cents' => $fresh->totalCents()]);

            return $fresh;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{
     *     title?: string,
     *     guests?: int,
     *     discount_cents?: int,
     *     quote_valid_until?: string|null,
     *     notes?: string|null,
     *     items?: array<int, array{description: string, quantity?: int, unit_price_cents: int, per_guest?: bool}>
     * }
     *
     * @throws ValidationException
     */
    private function validate(array $data): array
    {
        $rules = [];

        foreach ($this->quoteRules() as $field => $fieldRules) {
            $rules[$field] = str_contains($field, '.') ? $fieldRules : ['sometimes', ...$fieldRules];
        }

        /** @phpstan-ignore return.type */
        return Validator::make($data, $rules, attributes: $this->quoteAttributes())->validate();
    }
}
