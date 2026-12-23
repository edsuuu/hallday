<?php

declare(strict_types=1);

use App\Actions\Parties\CancelParty;
use App\Actions\Parties\CompleteParty;
use App\Actions\Parties\HoldParty;
use App\Actions\Parties\RescheduleParty;
use App\Domain\Exceptions\InvalidPeriod;
use App\Domain\Exceptions\InvalidTransition;
use App\Domain\Exceptions\SpaceUnavailable;
use App\Domain\PartyStatus;
use App\Livewire\Parties\History;
use App\Livewire\Parties\Show;
use App\Models\Installment;
use App\Models\Party;
use App\Models\Space;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->travelTo('2027-02-01 10:00');

    $this->user = User::factory()->create(['name' => 'Ana Atendente']);
    $this->manager = User::factory()->manager()->create();
    $this->space = Space::factory()->create(['name' => 'Salão Azul']);
    $this->party = Party::factory()->for($this->space)->create([
        'title' => 'Bodas de prata',
        'starts_at' => '2027-03-06 14:00',
        'ends_at' => '2027-03-06 18:00',
    ]);

    $this->quote = fn (string $startsAt = '2027-03-06 14:00', string $endsAt = '2027-03-06 18:00'): Party => Party::factory()
        ->for($this->space)
        ->create(['starts_at' => $startsAt, 'ends_at' => $endsAt]);
    $this->hold = fn (Party $party): Party => resolve(HoldParty::class)->handle($party, $this->user, null);
    $this->reschedule = fn (Party $party, string $startsAt, string $endsAt, ?Space $space = null): Party => resolve(RescheduleParty::class)->handle(
        $party,
        $this->user,
        $space->id ?? $party->space_id,
        CarbonImmutable::parse($startsAt),
        CarbonImmutable::parse($endsAt),
    );
    $this->cancel = fn (Party $party, ?User $actor = null): Party => resolve(CancelParty::class)->handle($party, $actor ?? $this->user, 'Cliente desistiu');
    $this->complete = fn (Party $party): Party => resolve(CompleteParty::class)->handle($party, $this->user);
    $this->period = fn (Party $party): string => sprintf('%s %s', $party->starts_at->format('d/m H:i'), $party->ends_at->format('d/m H:i'));
});

test('remarcar orçamento muda os campos, sem ocupar o espaço', function (): void {
    $other = Space::factory()->create(['name' => 'Salão Verde']);

    $party = ($this->reschedule)($this->party, '2027-04-10 19:00', '2027-04-11 01:30', $other)->refresh();

    expect(($this->period)($party))->toBe('10/04 19:00 11/04 01:30')
        ->and($party->space_id)->toBe($other->id)
        ->and($party->status)->toBe(PartyStatus::Quote)
        ->and($party->occupancies()->count())->toBe(0)
        ->and($party->logs()->sole()->action)->toBe('rescheduled')
        ->and($party->logs()->sole()->details)->toBe([
            'from' => ['space' => 'Salão Azul', 'starts_at' => '2027-03-06 14:00', 'ends_at' => '2027-03-06 18:00'],
            'to' => ['space' => 'Salão Verde', 'starts_at' => '2027-04-10 19:00', 'ends_at' => '2027-04-11 01:30'],
        ]);
});

test('remarcar pré-reserva troca os slots e devolve o horário antigo', function (): void {
    ($this->hold)($this->party);

    $party = ($this->reschedule)($this->party, '2027-03-13 14:00', '2027-03-13 16:00');

    expect($party->status)->toBe(PartyStatus::Held)
        ->and($party->occupancies()->count())->toBe(4)
        ->and(($this->hold)(($this->quote)())->status)->toBe(PartyStatus::Held)
        ->and(fn (): Party => ($this->hold)(($this->quote)('2027-03-13 15:00', '2027-03-13 17:00')))->toThrow(SpaceUnavailable::class);
});

test('o novo período pode se sobrepor ao da própria festa', function (): void {
    ($this->hold)($this->party);

    $party = ($this->reschedule)($this->party, '2027-03-06 15:00', '2027-03-06 19:00');

    expect($party->occupancies()->count())->toBe(8);
    $this->command('app:check-integrity')->assertExitCode(0);
});

test('conflito não muda nada: a festa continua com o período antigo', function (): void {
    ($this->hold)($this->party);
    ($this->hold)(($this->quote)('2027-03-07 10:00', '2027-03-07 12:00'));

    expect(fn (): Party => ($this->reschedule)($this->party, '2027-03-07 11:00', '2027-03-07 15:00'))
        ->toThrow(SpaceUnavailable::class, 'de 07/03/2027 10:00 a 07/03/2027 12:00');

    $party = $this->party->refresh();

    expect(($this->period)($party))->toBe('06/03 14:00 06/03 18:00')
        ->and($party->occupancies()->count())->toBe(8)
        ->and($party->logs()->where('action', 'rescheduled')->count())->toBe(0);
    $this->command('app:check-integrity')->assertExitCode(0);
});

test('horário fora da grade é recusado, em orçamento e em pré-reserva', function (bool $held): void {
    if ($held) {
        ($this->hold)($this->party);
    }

    expect(fn (): Party => ($this->reschedule)($this->party, '2027-03-06 18:15', '2027-03-06 20:00'))->toThrow(InvalidPeriod::class, 'hora cheia ou meia hora')
        ->and(($this->period)($this->party->refresh()))->toBe('06/03 14:00 06/03 18:00')
        ->and($this->party->occupancies()->count())->toBe($held ? 8 : 0);
})->with([false, true]);

test('festa confirmada, realizada ou cancelada não é remarcada, nem por aba velha', function (PartyStatus $status): void {
    Party::query()->whereKey($this->party->id)->update(['status' => $status]);

    expect(fn (): Party => ($this->reschedule)($this->party, '2027-03-13 14:00', '2027-03-13 18:00'))
        ->toThrow(InvalidTransition::class, 'não pode ser remarcada')
        ->and(($this->period)($this->party->refresh()))->toBe('06/03 14:00 06/03 18:00');
})->with([PartyStatus::Confirmed, PartyStatus::Done, PartyStatus::Cancelled]);

test('espaço desativado não recebe festa de outro espaço, mas a que já está nele muda de data', function (): void {
    $inactive = Space::factory()->create(['active' => false]);

    expect(fn (): Party => ($this->reschedule)($this->party, '2027-03-13 14:00', '2027-03-13 18:00', $inactive))->toThrow(ValidationException::class);

    $this->space->update(['active' => false]);

    expect(($this->period)(($this->reschedule)($this->party, '2027-03-13 14:00', '2027-03-13 18:00')))->toBe('13/03 14:00 13/03 18:00');
});

test('remarcar para o mesmo período e espaço não grava passo no histórico', function (): void {
    ($this->reschedule)($this->party, '2027-03-06 14:00', '2027-03-06 18:00');

    expect($this->party->logs()->count())->toBe(0);
});

test('cancelar libera o horário, cancela as parcelas em aberto e mantém as pagas', function (): void {
    ($this->hold)($this->party);
    $paid = Installment::factory()->for($this->party)->create(['number' => 1, 'paid_at' => '2027-01-20 09:00', 'payment_method' => 'pix', 'paid_by' => $this->user->id]);
    $open = Installment::factory()->for($this->party)->create(['number' => 2]);
    $paidBefore = $paid->refresh()->getAttributes();

    $party = ($this->cancel)($this->party)->refresh();

    expect($party->status)->toBe(PartyStatus::Cancelled)
        ->and($party->cancel_reason)->toBe('Cliente desistiu')
        ->and($party->cancelled_at?->format('Y-m-d H:i'))->toBe('2027-02-01 10:00')
        ->and($party->hold_until)->toBeNull()
        ->and($party->occupancies()->count())->toBe(0)
        ->and($open->refresh()->cancelled_at)->not->toBeNull()
        ->and($paid->refresh()->getAttributes())->toBe($paidBefore)
        ->and($party->logs()->where('action', 'cancelled')->sole()->details)->toBe(['reason' => 'Cliente desistiu'])
        ->and(($this->hold)(($this->quote)())->status)->toBe(PartyStatus::Held);
    $this->command('app:check-integrity')->assertExitCode(0);
});

test('cancelar exige motivo', function (): void {
    expect(fn (): Party => resolve(CancelParty::class)->handle($this->party, $this->user, "  \n "))->toThrow(ValidationException::class)
        ->and($this->party->refresh()->status)->toBe(PartyStatus::Quote);
});

test('festa confirmada só o gerente cancela', function (): void {
    ($this->hold)($this->party);
    Party::query()->whereKey($this->party->id)->update(['status' => PartyStatus::Confirmed]);

    expect(fn (): Party => ($this->cancel)($this->party))->toThrow(AuthorizationException::class)
        ->and($this->party->refresh()->status)->toBe(PartyStatus::Confirmed)
        ->and($this->party->occupancies()->count())->toBe(8)
        ->and(($this->cancel)($this->party, $this->manager)->status)->toBe(PartyStatus::Cancelled)
        ->and($this->party->occupancies()->count())->toBe(0);
});

test('festa realizada ou já cancelada não é cancelada', function (PartyStatus $status): void {
    $this->party->update(['status' => $status]);

    expect(fn (): Party => ($this->cancel)($this->party, $this->manager))->toThrow(InvalidTransition::class)
        ->and($this->party->logs()->count())->toBe(0);
})->with([PartyStatus::Done, PartyStatus::Cancelled]);

test('realizar só depois do início e só festa confirmada', function (): void {
    ($this->hold)($this->party);

    expect(fn (): Party => ($this->complete)($this->party))->toThrow(InvalidTransition::class);

    Party::query()->whereKey($this->party->id)->update(['status' => PartyStatus::Confirmed]);
    $this->travelTo('2027-03-06 13:30');

    expect(fn (): Party => ($this->complete)($this->party))->toThrow(InvalidTransition::class, 'depois do início');

    $this->travelTo('2027-03-06 14:00');
    $party = ($this->complete)($this->party);

    expect($party->status)->toBe(PartyStatus::Done)
        ->and($party->occupancies()->count())->toBe(8)
        ->and($party->logs()->where('action', 'completed')->sole()->user_id)->toBe($this->user->id)
        ->and(fn (): Party => ($this->complete)($this->party))->toThrow(InvalidTransition::class);
});

test('a ficha remarca, e no conflito mantém o período e mostra quem ocupa', function (): void {
    $this->actingAs($this->user);
    ($this->hold)($this->party);
    ($this->hold)(($this->quote)('2027-03-07 10:00', '2027-03-07 12:00'));

    $screen = Livewire::test(Show::class, ['partyId' => $this->party->id]);
    $screen->assertSee('Remarcar')->assertSet('startsOn', '2027-03-06')->assertSet('startsAt', '14:00');

    $screen->set('startsOn', '2027-03-07')->set('startsAt', '11:00')->set('endsOn', '2027-03-07')->set('endsAt', '13:00');
    $screen->call('reschedule')->assertHasErrors('period');
    $screen->assertSee('de 07/03/2027 10:00 a 07/03/2027 12:00');

    $screen->set('startsAt', '12:15')->call('reschedule')->assertHasErrors('period');
    $screen->assertSee('hora cheia ou meia hora');
    $screen->set('startsAt', '')->call('reschedule')->assertHasErrors('startsAt');

    expect(($this->period)($this->party->refresh()))->toBe('06/03 14:00 06/03 18:00');

    $screen->set('startsAt', '12:00')->call('reschedule');
    $screen->assertHasNoErrors();
    $screen->assertDispatched('toast', variant: 'success', text: 'Festa remarcada.');
    $screen->assertDispatched('party-updated');
    $screen->assertSee('07/03/2027 12:00 a 07/03/2027 13:00');
});

test('reabrir a remarcação traz o que está gravado, não o que ficou digitado', function (): void {
    $this->actingAs($this->user);

    $screen = Livewire::test(Show::class, ['partyId' => $this->party->id])->set('startsOn', '2030-01-01');
    ($this->reschedule)($this->party, '2027-03-13 14:00', '2027-03-13 18:00');

    $screen->call('fillRescheduleForm')->assertSet('startsOn', '2027-03-13');
});

test('a ficha cancela com motivo e mostra o motivo', function (): void {
    $this->actingAs($this->user);

    $screen = Livewire::test(Show::class, ['partyId' => $this->party->id]);
    $screen->assertSee('Cancelar festa');
    $screen->call('cancel')->assertHasErrors('cancelReason');

    $screen->set('cancelReason', 'Mudou de cidade')->call('cancel');
    $screen->assertDispatched('toast', variant: 'success', text: 'Festa cancelada.');
    $screen->assertSee('Cancelada')
        ->assertSee('Mudou de cidade')
        ->assertDontSee('Cancelar festa')
        ->assertDontSee('Remarcar');
});

test('atendente não vê nem consegue cancelar festa confirmada pela ficha', function (): void {
    $this->party->update(['status' => PartyStatus::Confirmed]);
    $this->actingAs($this->user);

    Livewire::test(Show::class, ['partyId' => $this->party->id])
        ->assertDontSee('Cancelar festa')
        ->set('cancelReason', 'Quero cancelar')
        ->call('cancel')
        ->assertForbidden();

    expect($this->party->refresh()->status)->toBe(PartyStatus::Confirmed);

    $this->actingAs($this->manager);
    Livewire::test(Show::class, ['partyId' => $this->party->id])->assertSee('Cancelar festa');
});

test('a ficha só oferece realizar depois do início', function (): void {
    $this->party->update(['status' => PartyStatus::Confirmed]);
    $this->actingAs($this->user);

    Livewire::test(Show::class, ['partyId' => $this->party->id])->assertDontSee('Marcar como realizada');

    $this->travelTo('2027-03-06 15:00');

    $screen = Livewire::test(Show::class, ['partyId' => $this->party->id]);
    $screen->assertSee('Marcar como realizada');

    $screen->call('complete')->assertDispatched('toast', variant: 'success', text: 'Festa marcada como realizada.');
    $screen->assertSee('Realizada');
});

test('o histórico conta o que mudou, por quem e quando', function (): void {
    ($this->hold)($this->party);
    ($this->reschedule)($this->party, '2027-03-13 14:00', '2027-03-13 18:00');
    ($this->cancel)($this->party);

    $this->actingAs($this->user);

    $screen = Livewire::test(History::class, ['partyId' => $this->party->id]);
    $screen->assertSeeInOrder(['Cancelou a festa', 'Cliente desistiu', 'Remarcou', 'Reservou a data']);
    $screen->assertSee('De Salão Azul, 06/03/2027 14:00 a 06/03/2027 18:00 para Salão Azul, 13/03/2027 14:00 a 13/03/2027 18:00')
        ->assertSee('Ana Atendente')
        ->assertSee('01/02/2027 10:00');
});
