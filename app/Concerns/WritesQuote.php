<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Domain\Money;
use App\Models\Party;
use Illuminate\Validation\ValidationException;

/**
 * O que criar e editar um orçamento têm em comum: campos, itens e o total nunca negativo.
 */
trait WritesQuote
{
    /**
     * @return array<string, list<string>>
     */
    private function quoteRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'guests' => ['required', 'integer', 'between:1,100000'],
            'discount_cents' => ['sometimes', 'required', 'integer:strict', 'min:0'],
            'quote_valid_until' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['sometimes', 'present', 'array', 'max:200'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['integer', 'between:1,100000'],
            'items.*.unit_price_cents' => ['required', 'integer:strict', 'between:0,99999999999'],
            'items.*.per_guest' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function quoteAttributes(): array
    {
        return [
            'title' => 'título',
            'guests' => 'convidados',
            'discount_cents' => 'desconto',
            'quote_valid_until' => 'validade',
            'notes' => 'observações',
            'items' => 'itens',
            'items.*.description' => 'descrição do item',
            'items.*.quantity' => 'quantidade do item',
            'items.*.unit_price_cents' => 'preço do item',
            'items.*.per_guest' => 'por convidado',
        ];
    }

    /**
     * @param  array<int, array{description: string, quantity?: int, unit_price_cents: int, per_guest?: bool}>  $items
     */
    private function addItems(Party $party, array $items): void
    {
        foreach (array_values($items) as $position => $item) {
            $party->items()->create([
                'description' => $item['description'],
                'quantity' => $item['quantity'] ?? 1,
                'unit_price_cents' => $item['unit_price_cents'],
                'per_guest' => $item['per_guest'] ?? false,
                'position' => $position,
            ]);
        }
    }

    /**
     * Chamado dentro da transação, depois de gravar: a recusa desfaz tudo.
     *
     * @throws ValidationException
     */
    private function refuseNegativeTotal(Party $party): void
    {
        $party->load('items');

        if ($party->totalCents() >= 0) {
            return;
        }

        throw ValidationException::withMessages([
            'discount_cents' => sprintf(
                'O desconto não pode passar da soma dos itens (%s).',
                Money::format($party->totalCents() + $party->discount_cents),
            ),
        ]);
    }
}
