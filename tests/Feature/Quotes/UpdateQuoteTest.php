<?php

declare(strict_types=1);

use App\Actions\Parties\HoldParty;
use App\Actions\Parties\UpdateQuote;
use App\Domain\Exceptions\InvalidTransition;
use App\Domain\PartyStatus;
use App\Livewire\Parties\Items;
use App\Models\Package;
use App\Models\Party;
use App\Models\PartyItem;
use App\Models\Space;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

/**
 * @param  array<string, mixed>  $data
 */
function applyUpdate(Party $party, User $user, array $data): Party
{
    return resolve(UpdateQuote::class)->handle($party, $user, $data);
}

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->party = Party::factory()->create(['title' => 'Casamento', 'guests' => 120, 'discount_cents' => 10000]);
    PartyItem::factory()->for($this->party)->create(['description' => 'Locação', 'unit_price_cents' => 250000, 'position' => 0]);
    PartyItem::factory()->for($this->party)->create(['description' => 'Extra', 'unit_price_cents' => 3333, 'quantity' => 3, 'position' => 1]);
    $this->snapshot = fn (): array => [
        $this->party->fresh()?->getAttributes(),
        $this->party->items()->get()->map->only(['description', 'quantity', 'unit_price_cents', 'per_guest'])->all(),
        $this->party->occupancies()->orderBy('slot')->pluck('slot')->all(),
    ];
});

test('grava os campos permitidos, troca os itens e registra no histórico', function (): void {
    $party = applyUpdate($this->party, $this->user, [
        'title' => 'Casamento de Ana',
        'guests' => 121,
        'discount_cents' => 5000,
        'quote_valid_until' => '2027-02-10',
        'notes' => 'Sem pista de dança',
        'items' => [['description' => 'Buffet', 'unit_price_cents' => 8990, 'per_guest' => true]],
    ]);

    expect($party->fresh()?->title)->toBe('Casamento de Ana')
        ->and($party->fresh()?->quote_valid_until?->format('Y-m-d'))->toBe('2027-02-10')
        ->and($party->fresh()?->totalCents())->toBe(121 * 8990 - 5000)
        ->and($party->items()->count())->toBe(1)
        ->and($party->logs()->sole()->action)->toBe('quote_updated');
});

test('período e espaço de uma pré-reserva não mudam por aqui', function (string $key, mixed $value): void {
    resolve(HoldParty::class)->handle($this->party, $this->user, null);
    $before = ($this->snapshot)();

    expect(fn (): Party => applyUpdate($this->party, $this->user, ['title' => 'Outro', $key => $value]))
        ->toThrow(InvalidArgumentException::class, $key)
        ->and(($this->snapshot)())->toEqual($before);
})->with([
    ['starts_at', '2027-04-01 18:00'],
    ['ends_at', '2027-03-07 02:00'],
    ['space_id', fn (): int => Space::factory()->create()->id],
    ['status', 'confirmed'],
]);

test('pré-reserva ainda aceita itens e mantém os slots', function (): void {
    resolve(HoldParty::class)->handle($this->party, $this->user, null);

    applyUpdate($this->party, $this->user, ['items' => [['description' => 'Locação', 'unit_price_cents' => 300000]]]);

    expect($this->party->fresh()?->totalCents())->toBe(290000)
        ->and($this->party->occupancies()->count())->toBe(10);
});

test('confirmada em outra aba não aceita itens', function (PartyStatus $status): void {
    $stale = $this->party->fresh();
    $this->party->update(['status' => $status]);
    $before = ($this->snapshot)();

    expect($stale?->status)->toBe(PartyStatus::Quote)
        ->and(fn (): Party => resolve(UpdateQuote::class)->handle($stale ?? $this->party, $this->user, ['items' => []]))
        ->toThrow(InvalidTransition::class)
        ->and(($this->snapshot)())->toEqual($before);
})->with([PartyStatus::Confirmed, PartyStatus::Done, PartyStatus::Cancelled]);

test('total negativo é recusado e nada muda', function (array $data): void {
    /** @var array<string, mixed> $data */
    $before = ($this->snapshot)();

    expect(fn (): Party => applyUpdate($this->party, $this->user, $data))
        ->toThrow(ValidationException::class, 'O desconto não pode passar da soma dos itens')
        ->and(($this->snapshot)())->toEqual($before)
        ->and($this->party->logs()->count())->toBe(0);
})->with([
    'desconto maior que a soma' => [['title' => 'Outro', 'discount_cents' => 260000]],
    'item removido' => [['discount_cents' => 10000, 'items' => [['description' => 'Extra', 'unit_price_cents' => 3333]]]],
    'todos os itens removidos' => [['items' => []]],
]);

test('convidados reduzidos não deixam o total negativo', function (): void {
    applyUpdate($this->party, $this->user, ['discount_cents' => 1000000, 'items' => [['description' => 'Buffet', 'unit_price_cents' => 8990, 'per_guest' => true]]]);

    expect(fn (): Party => applyUpdate($this->party, $this->user, ['guests' => 10]))->toThrow(ValidationException::class)
        ->and($this->party->fresh()?->guests)->toBe(120);
});

test('a tela edita itens, adiciona pacote e mostra o desconto recusado no campo', function (): void {
    $this->actingAs($this->user);
    $package = Package::factory()->create(['name' => 'Buffet completo']);

    $screen = Livewire::test(Items::class, ['partyId' => $this->party->id]);

    $screen->assertSet('discount', '100,00')
        ->assertSet('rows.1.unitPrice', '33,33')
        ->set('packageId', (string) $package->id)
        ->call('addPackage')
        ->assertSet('rows.2.description', 'Buffet completo')
        ->assertSet('rows.2.perGuest', true)
        ->call('addRent')
        ->assertSet('rows.3.description', 'Locação: '.$this->party->space->name)
        ->call('removeRow', 3)
        ->set('guests', '121')
        ->call('save')
        ->assertHasNoErrors();
    $screen->assertDispatched('party-updated');

    expect($this->party->fresh()?->totalCents())->toBe(250000 + 3 * 3333 + 121 * 8990 - 10000);

    $screen->set('discount', '99.999,00')->call('save')->assertHasErrors('discount');
    $screen->set('discount', '1,234.56')->call('save')->assertHasErrors('discount');
    $screen->set('discount', '')->set('rows.0.unitPrice', '-5')->call('save')->assertHasErrors('rows.0.unitPrice');
    $screen->set('rows.0.unitPrice', '1,00')->set('rows.0.quantity', '0')->call('save')->assertHasErrors('rows.0.quantity');

    expect($this->party->fresh()?->discount_cents)->toBe(10000);
});

test('a tela de uma festa confirmada em outra aba não grava e passa a só leitura', function (): void {
    $this->actingAs($this->user);

    $screen = Livewire::test(Items::class, ['partyId' => $this->party->id]);
    $this->party->update(['status' => PartyStatus::Confirmed]);

    $screen->call('removeRow', 0)->call('save')
        ->assertDispatched('toast', variant: 'danger');
    $screen->assertDontSee('Salvar orçamento');

    expect($this->party->items()->count())->toBe(2);
});

test('uma aba velha não apaga os itens gravados por outra', function (): void {
    $this->actingAs($this->user);

    $first = Livewire::test(Items::class, ['partyId' => $this->party->id]);
    $second = Livewire::test(Items::class, ['partyId' => $this->party->id]);

    $first->call('addExtra')
        ->set('rows.2.description', 'DJ')
        ->set('rows.2.unitPrice', '1.500,00')
        ->call('save')
        ->assertHasNoErrors();
    $after = ($this->snapshot)();

    $second->set('notes', 'Mesa de doces')
        ->call('save')
        ->assertDispatched('toast', variant: 'danger', text: 'Este orçamento mudou em outra aba. Recarregue antes de salvar.');
    $second->assertSet('notes', 'Mesa de doces');

    expect(($this->snapshot)())->toEqual($after);

    // Quem gravou continua com a marca em dia.
    $first->set('notes', 'Sem pista')->call('save')->assertHasNoErrors();

    expect($this->party->fresh()?->notes)->toBe('Sem pista');
});

test('item por convidado grava mesmo com a quantidade vazia ou zero', function (string $quantity): void {
    $this->actingAs($this->user);

    Livewire::test(Items::class, ['partyId' => $this->party->id])
        ->set('rows.0.quantity', $quantity)
        ->set('rows.0.perGuest', true)
        ->call('save')
        ->assertHasNoErrors();

    expect($this->party->items()->firstOrFail()->only(['quantity', 'per_guest']))->toBe(['quantity' => 1, 'per_guest' => true]);
})->with(['', '0']);
