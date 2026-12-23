<?php

declare(strict_types=1);

use App\Actions\Parties\CreateQuote;
use App\Domain\Exceptions\InvalidPeriod;
use App\Domain\PartyStatus;
use App\Livewire\Parties\Create;
use App\Models\Customer;
use App\Models\Party;
use App\Models\Space;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function quoteData(array $overrides = []): array
{
    return [
        'customer_id' => Customer::factory()->create()->id,
        'space_id' => Space::factory()->create()->id,
        'title' => 'Casamento',
        'starts_at' => '2027-03-06 18:00',
        'ends_at' => '2027-03-07 02:00',
        'guests' => 120,
        'items' => [['description' => 'Locação', 'unit_price_cents' => 250000]],
        ...$overrides,
    ];
}

test('cria o orçamento com itens e histórico, sem ocupar o espaço', function (): void {
    $user = User::factory()->create();

    $party = resolve(CreateQuote::class)->handle($user, quoteData());

    expect($party->status)->toBe(PartyStatus::Quote)
        ->and($party->totalCents())->toBe(250000)
        ->and($party->created_by)->toBe($user->id)
        ->and($party->logs()->pluck('action')->all())->toBe(['quote_created']);

    $this->assertDatabaseCount('occupancies', 0);
});

test('guarda a data no fuso do sistema mesmo que chegue em outro', function (): void {
    $party = resolve(CreateQuote::class)->handle(User::factory()->create(), quoteData([
        'starts_at' => new DateTimeImmutable('2027-03-06 21:00', new DateTimeZone('UTC')),
    ]));

    expect($party->fresh()?->starts_at->format('Y-m-d H:i'))->toBe('2027-03-06 18:00');
});

test('horário fora da grade é recusado e nada é criado', function (string $startsAt, string $endsAt): void {
    $data = quoteData(['starts_at' => $startsAt, 'ends_at' => $endsAt]);

    expect(fn (): Party => resolve(CreateQuote::class)->handle(User::factory()->create(), $data))
        ->toThrow(InvalidPeriod::class, 'Horário inválido');

    $this->assertDatabaseCount('parties', 0);
})->with([
    ['2027-03-06 18:15', '2027-03-06 23:00'],
    ['2027-03-06 18:00', '2027-03-06 22:45'],
    ['2027-03-06 18:00', '2027-03-06 17:00'],
]);

test('valor negativo, com casas ou em espaço desativado é recusado', function (string $key, mixed $value, string $field): void {
    $data = quoteData([$key => $value]);

    try {
        resolve(CreateQuote::class)->handle(User::factory()->create(), $data);
    } catch (ValidationException $validationException) {
        expect($validationException->errors())->toHaveKey($field);
        $this->assertDatabaseCount('parties', 0);

        return;
    }

    $this->fail('Aceitou dado inválido.');
})->with([
    ['items', [['description' => 'Extra', 'unit_price_cents' => -1]], 'items.0.unit_price_cents'],
    ['items', [['description' => 'Extra', 'unit_price_cents' => 10.5]], 'items.0.unit_price_cents'],
    ['items', [['description' => 'Extra', 'unit_price_cents' => 100, 'quantity' => 0]], 'items.0.quantity'],
    ['discount_cents', -1, 'discount_cents'],
    ['guests', 0, 'guests'],
    ['space_id', fn (): int => Space::factory()->create(['active' => false])->id, 'space_id'],
]);

test('a tela cria o orçamento e abre a ficha', function (): void {
    $space = Space::factory()->create(['base_price_cents' => 250000]);

    $this->actingAs(User::factory()->create());

    $screen = Livewire::test(Create::class)
        ->set('customerId', (string) Customer::factory()->create()->id)
        ->set('spaceId', (string) $space->id)
        ->set('title', 'Bodas')
        ->set('startsOn', '2027-03-06')
        ->set('startsAt', '20:00')
        ->set('endsOn', '2027-03-07')
        ->set('endsAt', '02:00')
        ->set('guests', '80')
        ->set('discount', '1.000,00')
        ->call('save');

    $screen->assertHasNoErrors();
    $screen->assertRedirect(route('parties.show', Party::query()->sole()));

    expect(Party::query()->sole()->totalCents())->toBe(150000);
});

test('a tela mostra horário inválido e desconto inválido no campo', function (string $startsAt, string $discount, string $field): void {
    $this->actingAs(User::factory()->create());

    $screen = Livewire::test(Create::class)
        ->set('customerId', (string) Customer::factory()->create()->id)
        ->set('spaceId', (string) Space::factory()->create()->id)
        ->set('title', 'Bodas')
        ->set('startsOn', '2027-03-06')
        ->set('startsAt', $startsAt)
        ->set('endsOn', '2027-03-06')
        ->set('endsAt', '23:00')
        ->set('guests', '80')
        ->set('discount', $discount)
        ->call('save');

    $screen->assertHasErrors($field);
    $screen->assertNoRedirect();

    $this->assertDatabaseCount('parties', 0);
})->with([
    ['18:15', '', 'startsAt'],
    ['18:00', '1,234.56', 'discount'],
    ['18:00', '9.999,00', 'discount'],
]);
