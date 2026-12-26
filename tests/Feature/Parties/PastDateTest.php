<?php

declare(strict_types=1);

use App\Actions\Parties\CreateQuote;
use App\Actions\Parties\HoldParty;
use App\Actions\Parties\RescheduleParty;
use App\Domain\Exceptions\InvalidPeriod;
use App\Domain\PartyStatus;
use App\Livewire\Parties\Create;
use App\Livewire\Parties\Show;
use App\Models\Customer;
use App\Models\Party;
use App\Models\Space;
use App\Models\User;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

function partyOn(string $day): Party
{
    return Party::factory()->create(['starts_at' => $day.' 14:00', 'ends_at' => $day.' 18:00']);
}

/**
 * Os três caminhos que põem uma festa num dia.
 */
function bookOn(string $action, User $actor, string $day): Party
{
    return match ($action) {
        'orçar' => resolve(CreateQuote::class)->handle($actor, [
            'customer_id' => Customer::factory()->create()->id,
            'space_id' => Space::factory()->create()->id,
            'title' => 'Bodas de prata',
            'starts_at' => $day.' 14:00',
            'ends_at' => $day.' 18:00',
            'guests' => 80,
        ]),
        'reservar' => resolve(HoldParty::class)->handle(partyOn($day), $actor, null),
        'remarcar' => resolve(RescheduleParty::class)->handle(
            $party = partyOn('2027-03-06'),
            $actor,
            $party->space_id,
            CarbonImmutable::parse($day.' 14:00'),
            CarbonImmutable::parse($day.' 18:00'),
        ),
        default => throw new LogicException($action),
    };
}

/*
 * 26/12 01:30 em UTC ainda é 25/12 22:30 em São Paulo: quem contar o dia em UTC erra os dois lados.
 */
beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-26 01:30', 'UTC'));

    $this->attendant = User::factory()->create();
    $this->manager = User::factory()->manager()->create();
});

test('atendente não orça, reserva nem remarca para um dia que já passou', function (string $action): void {
    expect(fn (): Party => bookOn($action, $this->attendant, '2026-12-24'))
        ->toThrow(InvalidPeriod::class, 'O dia 24/12/2026 já passou. Escolha de hoje em diante. Festa que já aconteceu, só o gerente registra.');

    $this->assertDatabaseCount('occupancies', 0);
    $this->assertDatabaseCount('party_logs', 0);
    expect(Party::query()->where('title', 'Bodas de prata')->exists())->toBeFalse()
        ->and(Party::query()->where('status', PartyStatus::Held)->exists())->toBeFalse();
})->with(['orçar', 'reservar', 'remarcar']);

test('o dia vira à meia-noite do fuso do espaço, não à de UTC', function (string $action): void {
    expect(bookOn($action, $this->attendant, '2026-12-25')->starts_at->format('Y-m-d H:i'))->toBe('2026-12-25 14:00');

    $this->travelTo(CarbonImmutable::parse('2026-12-26 03:00', 'UTC'));

    expect(fn (): Party => bookOn($action, $this->attendant, '2026-12-25'))->toThrow(InvalidPeriod::class, 'O dia 25/12/2026 já passou.');
})->with(['orçar', 'reservar', 'remarcar']);

test('gerente registra festa que já aconteceu', function (string $action): void {
    expect(bookOn($action, $this->manager, '2026-12-05')->starts_at->format('Y-m-d H:i'))->toBe('2026-12-05 14:00');
})->with(['orçar', 'reservar', 'remarcar']);

test('a tela de orçamento avisa antes de enviar e não cria nada', function (): void {
    $this->actingAs($this->attendant);

    $screen = Livewire::test(Create::class)
        ->set('customerId', (string) Customer::factory()->create()->id)
        ->set('spaceId', (string) Space::factory()->create()->id)
        ->set('title', 'Bodas de prata')
        ->set('startsOn', '2026-12-24')
        ->set('startsAt', '14:00')
        ->set('endsOn', '2026-12-24')
        ->set('endsAt', '18:00')
        ->set('guests', '80');

    $screen->assertSee('O dia 24/12/2026 já passou.');
    $screen->assertDontSee('Livre neste horário');
    $screen->call('save');
    $screen->assertHasErrors('startsAt');
    $screen->assertNoRedirect();

    $this->assertDatabaseCount('parties', 0);
});

test('a ficha recusa reservar e remarcar para um dia que já passou', function (): void {
    $this->actingAs($this->attendant);
    $past = partyOn('2026-12-24');

    Livewire::test(Show::class, ['partyId' => $past->id])
        ->call('hold')
        ->assertDispatched('toast', variant: 'danger', text: InvalidPeriod::alreadyPassed($past->starts_at)->getMessage());

    $screen = Livewire::test(Show::class, ['partyId' => partyOn('2027-03-06')->id])
        ->set('startsOn', '2026-12-24')
        ->set('endsOn', '2026-12-24')
        ->call('reschedule');

    $screen->assertHasErrors('period');
    $screen->assertSee('O dia 24/12/2026 já passou.');

    expect(Party::query()->where('status', PartyStatus::Held)->exists())->toBeFalse();
});
