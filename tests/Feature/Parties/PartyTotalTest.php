<?php

declare(strict_types=1);

use App\Actions\Parties\CreateQuote;
use App\Domain\Money;
use App\Models\Customer;
use App\Models\Party;
use App\Models\Space;
use App\Models\User;
use Illuminate\Validation\ValidationException;

function quoteWithTotals(int $guests, int $discountCents): Party
{
    return resolve(CreateQuote::class)->handle(User::factory()->create(), [
        'customer_id' => Customer::factory()->create()->id,
        'space_id' => Space::factory()->create()->id,
        'title' => 'Formatura',
        'starts_at' => '2027-03-06 18:00',
        'ends_at' => '2027-03-06 23:00',
        'guests' => $guests,
        'discount_cents' => $discountCents,
        'items' => [
            ['description' => 'Locação', 'unit_price_cents' => 250000],
            ['description' => 'Buffet', 'unit_price_cents' => 8990, 'per_guest' => true],
            ['description' => 'Extra', 'unit_price_cents' => 3333, 'quantity' => 3],
        ],
    ]);
}

test('soma locação, pacote por convidado e extras, menos o desconto', function (int $guests, string $total): void {
    expect(Money::format(quoteWithTotals($guests, 15000)->fresh()?->totalCents() ?? 0))->toBe($total);
})->with([
    [120, 'R$ 13.237,99'],
    [121, 'R$ 13.327,89'],
]);

test('desconto maior que a soma dos itens é recusado e nada é gravado', function (): void {
    expect(fn (): Party => quoteWithTotals(120, 1338800))->toThrow(ValidationException::class, 'O desconto não pode passar da soma dos itens (R$ 13.387,99).');

    $this->assertDatabaseCount('parties', 0);
    $this->assertDatabaseCount('party_items', 0);
    $this->assertDatabaseCount('party_logs', 0);
});

test('desconto igual à soma é cortesia', function (): void {
    expect(quoteWithTotals(120, 1338799)->totalCents())->toBe(0);
});
