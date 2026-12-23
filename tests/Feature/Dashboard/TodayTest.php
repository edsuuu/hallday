<?php

declare(strict_types=1);

use App\Domain\PartyStatus;
use App\Livewire\Dashboard\Today;
use App\Models\Installment;
use App\Models\Party;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

function bookedParty(string $title, string $startsAt, string $endsAt, PartyStatus $status = PartyStatus::Confirmed): Party
{
    return Party::factory()->create(['title' => $title, 'starts_at' => $startsAt, 'ends_at' => $endsAt, 'status' => $status]);
}

/**
 * @param  Testable<Component>  $screen
 * @return list<int>
 */
function panelIds(Testable $screen, string $list): array
{
    /** @var list<array{id: int}> $rows */
    $rows = $screen->viewData($list);

    return array_column($rows, 'id');
}

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-22 10:00'));
    $this->actingAs(User::factory()->create());
});

test('festa que começou ontem e termina hoje aparece', function (): void {
    $overnight = bookedParty('Virada', '2026-12-21 20:00', '2026-12-22 02:00');
    $ongoing = bookedParty('Fim de semana', '2026-12-21 18:00', '2026-12-23 12:00', PartyStatus::Done);
    bookedParty('Anteontem', '2026-12-20 18:00', '2026-12-21 23:00');

    $screen = Livewire::test(Today::class)->assertSee('Virada')->assertSee('Em andamento')->assertDontSee('Anteontem');

    expect(panelIds($screen, 'parties'))->toBe([$ongoing->id, $overnight->id]);
});

test('mostra as festas dos próximos 7 dias que ocupam o espaço', function (): void {
    $held = bookedParty('Reservada', '2026-12-24 18:00', '2026-12-24 23:00', PartyStatus::Held);
    $edge = bookedParty('No sétimo dia', '2026-12-29 22:00', '2026-12-29 23:30');
    bookedParty('No oitavo', '2026-12-30 00:00', '2026-12-30 04:00');
    bookedParty('Só orçamento', '2026-12-23 18:00', '2026-12-23 23:00', PartyStatus::Quote);
    bookedParty('Cancelada', '2026-12-25 18:00', '2026-12-25 23:00', PartyStatus::Cancelled);

    $screen = Livewire::test(Today::class)->assertSee(route('parties.show', $held->id));

    expect(panelIds($screen, 'parties'))->toBe([$held->id, $edge->id]);
});

test('separa parcelas atrasadas das que vencem em 7 dias', function (): void {
    $party = Party::factory()->create();
    $make = fn (int $number, string $due): Installment => Installment::factory()->for($party)->create(['number' => $number, 'due_date' => $due]);

    $late = $make(1, '2026-12-21');
    $today = $make(2, '2026-12-22');
    $edge = $make(3, '2026-12-29');
    $make(4, '2026-12-30');
    $make(5, '2026-12-01')->update(['paid_at' => now()]);
    $make(6, '2026-12-23')->update(['cancelled_at' => now()]);

    $screen = Livewire::test(Today::class)
        ->assertSee(route('parties.show', ['party' => $party->id, 'aba' => 'installments']))
        ->assertSee('parcela 1, venceu 21/12')
        ->assertSee('parcela 2, vence 22/12');

    expect(panelIds($screen, 'overdueInstallments'))->toBe([$late->id])
        ->and(panelIds($screen, 'dueInstallments'))->toBe([$today->id, $edge->id]);
});

test('mostra pré-reserva vencida, e a que vence hoje ainda vale', function (): void {
    $expired = Party::factory()->create(['title' => 'Venceu', 'status' => PartyStatus::Held, 'hold_until' => '2026-12-21']);
    Party::factory()->create(['status' => PartyStatus::Held, 'hold_until' => '2026-12-22']);
    Party::factory()->create(['status' => PartyStatus::Held, 'hold_until' => null]);
    Party::factory()->create(['status' => PartyStatus::Cancelled, 'hold_until' => '2026-12-01']);

    $screen = Livewire::test(Today::class)->assertSee('Venceu')->assertSee(route('parties.show', $expired->id));

    expect(panelIds($screen, 'expiredHolds'))->toBe([$expired->id]);
});

test('mostra tarefas atrasadas, sem as feitas nem as de festa cancelada', function (): void {
    $party = Party::factory()->create();
    $late = Task::factory()->for($party)->create(['due_date' => '2026-12-21', 'title' => 'Encomendar flores']);
    Task::factory()->for($party)->create(['due_date' => '2026-12-22']);
    Task::factory()->for($party)->create(['due_date' => '2026-12-21', 'done_at' => now()]);
    Task::factory()->for(Party::factory()->create(['status' => PartyStatus::Cancelled]))->create(['due_date' => '2026-12-21']);

    $screen = Livewire::test(Today::class)
        ->assertSee('Encomendar flores')
        ->assertSee(route('parties.show', ['party' => $party->id, 'aba' => 'tasks']));

    expect(panelIds($screen, 'overdueTasks'))->toBe([$late->id]);
});

test('painel vazio diz o que não há', function (): void {
    Livewire::test(Today::class)
        ->assertSee('Nenhuma festa em andamento nem nos próximos 7 dias')
        ->assertSee('Nenhuma parcela atrasada')
        ->assertSee('Nenhuma parcela vence nos próximos 7 dias')
        ->assertSee('Nenhuma pré-reserva vencida')
        ->assertSee('Nenhuma tarefa atrasada');
});
