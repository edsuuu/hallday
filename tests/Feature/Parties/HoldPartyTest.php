<?php

declare(strict_types=1);

use App\Actions\Parties\HoldParty;
use App\Actions\Parties\ReleaseHold;
use App\Domain\Exceptions\InvalidTransition;
use App\Domain\Exceptions\SpaceUnavailable;
use App\Domain\PartyStatus;
use App\Livewire\Parties\History;
use App\Livewire\Parties\Show;
use App\Models\Party;
use App\Models\Space;
use App\Models\User;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->space = Space::factory()->create();
    $this->first = Party::factory()->for($this->space)->create([
        'title' => 'Bodas de prata',
        'starts_at' => '2027-03-06 14:00',
        'ends_at' => '2027-03-06 18:00',
    ]);
    $this->hold = fn (Party $party): Party => resolve(HoldParty::class)->handle($party, $this->user, CarbonImmutable::parse('2027-02-01'));
    ($this->hold)($this->first);
});

test('reserva grava situação, um slot por meia hora e o histórico', function (): void {
    $party = $this->first->refresh();

    expect($party->status)->toBe(PartyStatus::Held)
        ->and($party->hold_until?->format('Y-m-d'))->toBe('2027-02-01')
        ->and($party->occupancies()->count())->toBe(8)
        ->and($party->logs()->sole()->only(['action', 'user_id']))->toBe(['action' => 'held', 'user_id' => $this->user->id]);
});

test('período sobreposto é recusado, cita a festa e não grava nada', function (string $startsAt, string $endsAt): void {
    $party = Party::factory()->for($this->space)->create(['starts_at' => '2027-03-06 '.$startsAt, 'ends_at' => '2027-03-06 '.$endsAt]);

    expect(fn (): Party => ($this->hold)($party))
        ->toThrow(SpaceUnavailable::class, 'Espaço ocupado por "Bodas de prata", de 06/03/2027 14:00 a 06/03/2027 18:00.');

    $party->refresh();

    expect($party->status)->toBe(PartyStatus::Quote)
        ->and($party->hold_until)->toBeNull()
        ->and($party->occupancies()->count())->toBe(0)
        ->and($party->logs()->count())->toBe(0);
})->with([
    'igual' => ['14:00', '18:00'],
    'parcial no início' => ['12:00', '14:30'],
    'parcial no fim' => ['17:30', '20:00'],
    'contido' => ['15:00', '16:00'],
    'englobando' => ['10:00', '22:00'],
]);

test('período encostado passa', function (string $startsAt, string $endsAt): void {
    $party = Party::factory()->for($this->space)->create(['starts_at' => '2027-03-06 '.$startsAt, 'ends_at' => '2027-03-06 '.$endsAt]);

    expect(($this->hold)($party)->status)->toBe(PartyStatus::Held);
})->with([
    'começa no fim da outra' => ['18:00', '22:00'],
    'termina no início da outra' => ['10:00', '14:00'],
]);

test('mesmo horário em outro espaço passa', function (): void {
    $party = Party::factory()->create(['starts_at' => '2027-03-06 14:00', 'ends_at' => '2027-03-06 18:00']);

    expect(($this->hold)($party)->status)->toBe(PartyStatus::Held);
});

test('festa confirmada ou realizada também bloqueia', function (PartyStatus $status): void {
    $this->first->update(['status' => $status]);

    expect(fn (): Party => ($this->hold)(Party::factory()->for($this->space)->create([
        'starts_at' => '2027-03-06 14:00',
        'ends_at' => '2027-03-06 18:00',
    ])))->toThrow(SpaceUnavailable::class, 'Bodas de prata');
})->with([PartyStatus::Confirmed, PartyStatus::Done]);

test('clique duplo ou aba velha não reserva duas vezes', function (): void {
    expect($this->first->status)->toBe(PartyStatus::Quote)
        ->and(fn (): Party => ($this->hold)($this->first))->toThrow(InvalidTransition::class, 'já está em "Pré-reserva"')
        ->and($this->first->occupancies()->count())->toBe(8);
});

test('liberar devolve o horário', function (): void {
    $released = resolve(ReleaseHold::class)->handle($this->first, $this->user);

    expect($released->status)->toBe(PartyStatus::Quote)
        ->and($released->hold_until)->toBeNull()
        ->and($released->occupancies()->count())->toBe(0);

    $other = Party::factory()->for($this->space)->create(['starts_at' => '2027-03-06 14:00', 'ends_at' => '2027-03-06 18:00']);

    expect(($this->hold)($other)->status)->toBe(PartyStatus::Held)
        ->and(fn (): Party => resolve(ReleaseHold::class)->handle($this->first, $this->user))->toThrow(InvalidTransition::class);
});

test('a ficha reserva, mostra o conflito e libera', function (): void {
    $this->actingAs($this->user);

    $party = Party::factory()->for($this->space)->create(['starts_at' => '2027-03-06 16:00', 'ends_at' => '2027-03-06 20:00']);

    $screen = Livewire::test(Show::class, ['partyId' => $party->id]);
    $screen->call('hold')->assertSee('Orçamento')
        ->assertDispatched('toast', variant: 'danger', text: 'Espaço ocupado por "Bodas de prata", de 06/03/2027 14:00 a 06/03/2027 18:00.');

    Livewire::test(Show::class, ['partyId' => $this->first->id])
        ->assertSee('Pré-reserva')
        ->call('release')
        ->assertDispatched('toast', variant: 'success', text: 'Pré-reserva liberada.');

    $screen->set('holdUntil', '2020-01-01')->call('hold')->assertHasErrors('holdUntil');
    $screen->set('holdUntil', '')->call('hold')->assertDispatched('toast', variant: 'success', text: 'Data reservada.');

    expect($party->refresh()->status)->toBe(PartyStatus::Held);

    Livewire::test(History::class, ['partyId' => $party->id])->assertSee('Reservou a data')->assertSee($this->user->name);
});
