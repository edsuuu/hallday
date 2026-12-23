<?php

declare(strict_types=1);

use App\Domain\PartyStatus;
use App\Livewire\Calendar\Month;
use App\Models\Party;
use App\Models\Space;
use App\Models\User;
use Livewire\Livewire;

/**
 * @return array<string, list<string>>
 */
function calendarEntries(string $month): array
{
    $entries = [];

    /** @var list<list<array{date: string, entries: list<array{title: string, time: string}>}>> $weeks */
    $weeks = Livewire::test(Month::class)->set('month', $month)->viewData('weeks');

    foreach ($weeks as $days) {
        foreach ($days as $day) {
            foreach ($day['entries'] as $entry) {
                $entries[$day['date']][] = $entry['title'].': '.$entry['time'];
            }
        }
    }

    return $entries;
}

beforeEach(function (): void {
    $this->actingAs(User::factory()->create());
});

test('festa de sexta a domingo aparece nos três dias', function (): void {
    Party::factory()->create(['title' => 'Retiro', 'starts_at' => '2027-03-05 18:00', 'ends_at' => '2027-03-07 12:00']);

    expect(calendarEntries('2027-03'))->toBe([
        '2027-03-05' => ['Retiro: 18:00'],
        '2027-03-06' => ['Retiro: continua o dia todo'],
        '2027-03-07' => ['Retiro: continua, até 12:00'],
    ]);
});

test('festa que cruza a virada do mês aparece em janeiro e em fevereiro', function (string $month): void {
    Party::factory()->create(['title' => 'Virada', 'starts_at' => '2027-01-31 20:00', 'ends_at' => '2027-02-01 02:00']);

    expect(calendarEntries($month))->toBe([
        '2027-01-31' => ['Virada: 20:00'],
        '2027-02-01' => ['Virada: continua, até 02:00'],
    ]);
})->with(['2027-01', '2027-02']);

test('festa que começa antes do primeiro dia da grade ainda aparece', function (): void {
    Party::factory()->create(['title' => 'Virada', 'starts_at' => '2026-08-01 20:00', 'ends_at' => '2026-08-02 02:00']);
    Party::factory()->create(['title' => 'Antes', 'starts_at' => '2026-02-28 20:00', 'ends_at' => '2026-03-01 02:00']);

    expect(calendarEntries('2026-03'))->toBe(['2026-03-01' => ['Antes: continua, até 02:00']]);
});

test('fim à meia-noite não entra no dia seguinte', function (): void {
    Party::factory()->create(['title' => 'Jantar', 'starts_at' => '2027-03-05 18:00', 'ends_at' => '2027-03-06 00:00']);

    expect(calendarEntries('2027-03'))->toBe(['2027-03-05' => ['Jantar: 18:00']]);
});

test('orçamentos da mesma data aparecem juntos e cancelada não aparece', function (): void {
    Party::factory()->create(['title' => 'A']);
    Party::factory()->create(['title' => 'B', 'status' => PartyStatus::Held]);
    Party::factory()->create(['title' => 'C', 'status' => PartyStatus::Cancelled]);

    expect(calendarEntries('2027-03'))->toBe(['2027-03-06' => ['A: 18:00', 'B: 18:00']]);
});

test('navega entre meses, mostra a situação por texto e ignora mês inválido', function (): void {
    Party::factory()->create(['title' => 'Bodas', 'starts_at' => '2027-03-20 18:00', 'ends_at' => '2027-03-20 23:00']);
    $this->travelTo('2027-02-10');

    Livewire::test(Month::class)
        ->assertSee('fevereiro de 2027')
        ->call('nextMonth')
        ->assertSee('março de 2027')
        ->assertSee('Bodas')
        ->assertSee('Orçamento')
        ->call('previousMonth')
        ->assertDontSee('Bodas')
        ->set('month', "2027-13' OR 1=1")
        ->assertSee('fevereiro de 2027');
});

test('a continuação é marcada e a festa fica na mesma linha em todos os dias da semana', function (): void {
    Party::factory()->create(['title' => 'Retiro', 'starts_at' => '2027-03-05 18:00', 'ends_at' => '2027-03-07 12:00']);
    Party::factory()->create(['title' => 'Bodas', 'starts_at' => '2027-03-06 10:00', 'ends_at' => '2027-03-06 14:00']);
    Party::factory()->create(['title' => 'Almoço', 'starts_at' => '2027-03-07 11:00', 'ends_at' => '2027-03-07 15:00']);

    $entries = [];

    /** @var list<list<array{date: string, entries: list<array{title: string, lane: int, continued: bool, continues: bool, until: string}>}>> $weeks */
    $weeks = Livewire::test(Month::class)->set('month', '2027-03')->viewData('weeks');

    foreach ($weeks as $days) {
        foreach ($days as $day) {
            foreach ($day['entries'] as $entry) {
                $entries[$day['date']][$entry['title']] = [$entry['lane'], $entry['continued'], $entry['continues'], $entry['until']];
            }
        }
    }

    expect($entries)->toBe([
        '2027-03-05' => ['Retiro' => [1, false, true, 'até dom 12:00']],
        '2027-03-06' => ['Retiro' => [1, true, true, ''], 'Bodas' => [2, false, false, 'às 14:00']],
        '2027-03-07' => ['Retiro' => [1, true, false, ''], 'Almoço' => [2, false, false, 'às 15:00']],
    ]);
});

test('a linha liberada por uma festa é usada pela próxima da mesma semana', function (): void {
    Party::factory()->create(['title' => 'Fim na meia-noite', 'starts_at' => '2027-03-08 18:00', 'ends_at' => '2027-03-10 00:00']);
    Party::factory()->create(['title' => 'Seguinte', 'starts_at' => '2027-03-10 18:00', 'ends_at' => '2027-03-10 23:00']);

    Livewire::test(Month::class)->set('month', '2027-03')
        ->assertViewHas('weeks', fn (array $weeks): bool => collect($weeks)->flatten(1)->pluck('entries')->flatten(1)->pluck('lane')->all() === [1, 1, 1]);
});

test('filtra por espaço e ignora espaço que não existe', function (): void {
    $garden = Space::factory()->create(['name' => 'Jardim']);
    Party::factory()->create(['title' => 'No jardim', 'space_id' => $garden->id]);
    Party::factory()->create(['title' => 'No salão']);

    Livewire::test(Month::class)->set('month', '2027-03')
        ->assertSee(['No jardim', 'No salão', '2 festas no mês'])
        ->set('space', (string) $garden->id)
        ->assertSee(['No jardim', '1 festa no mês'])
        ->assertDontSee('No salão')
        ->set('space', '999')
        ->assertSee(['No jardim', 'No salão']);
});

test('no celular o mês vira lista por dia, com os dias sem festa agrupados e hoje sempre à vista', function (): void {
    $this->travelTo('2027-03-10 09:00');
    Party::factory()->create(['title' => 'Virada', 'starts_at' => '2027-03-06 20:00', 'ends_at' => '2027-03-07 02:00']);

    $screen = Livewire::test(Month::class);

    /** @var list<array{free: string, day: array{number: int}|null}> $agenda */
    $agenda = $screen->viewData('agenda');

    expect(array_map(fn (array $row): string => is_null($row['day']) ? $row['free'] : (string) $row['day']['number'], $agenda))
        ->toBe(['1 a 5', '6', '7', '8 e 9', '10', '11 a 31']);

    $screen->call('nextMonth')->assertSee('Nenhuma festa em abril de 2027')
        ->call('currentMonth')->assertSee('março de 2027')->assertDontSee('Nenhuma festa');
});
