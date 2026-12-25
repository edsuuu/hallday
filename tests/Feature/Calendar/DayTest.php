<?php

declare(strict_types=1);

use App\Domain\PartyStatus;
use App\Livewire\Calendar\Month;
use App\Models\Party;
use App\Models\User;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

beforeEach(function (): void {
    CarbonImmutable::setTestNow('2027-03-10 12:00');
    $this->actingAs(User::factory()->create());
});

test('o dia tocado mostra as festas dele, e a cancelada não', function (): void {
    Party::factory()->create(['title' => 'Retiro', 'starts_at' => '2027-05-07 18:00', 'ends_at' => '2027-05-09 12:00']);
    Party::factory()->create(['title' => 'Outro dia', 'starts_at' => '2027-05-20 18:00', 'ends_at' => '2027-05-20 22:00']);
    Party::factory()->create(['title' => 'Desmarcada', 'status' => PartyStatus::Cancelled, 'starts_at' => '2027-05-08 18:00', 'ends_at' => '2027-05-08 22:00']);

    $this->get('/calendario?dia=2027-05-08')
        ->assertOk()
        ->assertSee('sex 7, 18:00 até dom 9, 12:00')
        ->assertSee('maio de 2027', false)
        ->assertSee('Abrir ficha<span class="sr-only"> de Retiro', false)
        ->assertDontSee('de Outro dia</span>', false)
        ->assertDontSee('Desmarcada');
});

test('dia inexistente abre o calendário de hoje', function (string $day): void {
    $this->get('/calendario?'.http_build_query(['dia' => $day]))->assertOk()->assertSee('10 de março', false)->assertSee('opens-at-month', false);
})->with(['2027-02-30', 'ontem', '1999-01-01']);

test('a ficha abre o livro no mês da festa, com os dias dela marcados', function (): void {
    $party = Party::factory()->create(['starts_at' => '2027-05-07 18:00', 'ends_at' => '2027-05-07 22:00']);
    $selected = [];

    /** @var list<list<array{date: string, isSelected: bool, isTabStop: bool}>> $weeks */
    $weeks = Livewire::test(Month::class, ['partyId' => $party->id])->assertSet('month', '2027-05')->viewData('weeks');

    foreach ($weeks as $days) {
        foreach ($days as $day) {
            if ($day['isSelected'] || $day['isTabStop']) {
                $selected[] = $day;
            }
        }
    }

    expect($selected)->toHaveCount(1)
        ->and($selected[0])->toMatchArray(['date' => '2027-05-07', 'isSelected' => true, 'isTabStop' => true]);
});
