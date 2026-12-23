<?php

declare(strict_types=1);

use App\Actions\Parties\CancelParty;
use App\Actions\Parties\HoldParty;
use App\Actions\Parties\RescheduleParty;
use App\Domain\Exceptions\SpaceUnavailable;
use App\Domain\PartyStatus;
use App\Models\Party;
use App\Models\Space;
use App\Models\User;
use Carbon\CarbonImmutable;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->space = Space::factory()->create();

    $this->quote = fn (string $startsAt, string $endsAt): Party => Party::factory()->for($this->space)->create(['starts_at' => $startsAt, 'ends_at' => $endsAt]);
    $this->hold = fn (Party $party): Party => resolve(HoldParty::class)->handle($party, $this->user, null);

    // Cruza a meia-noite e a virada do mês.
    $this->night = ($this->hold)(($this->quote)('2027-01-31 20:00', '2027-02-01 02:00'));
});

test('a festa que vira a noite bloqueia a madrugada do dia seguinte', function (string $startsAt, string $endsAt): void {
    expect(fn (): Party => ($this->hold)(($this->quote)($startsAt, $endsAt)))->toThrow(SpaceUnavailable::class);
})->with([
    'só na madrugada' => ['2027-02-01 00:00', '2027-02-01 01:00'],
    'último meio horário' => ['2027-02-01 01:30', '2027-02-01 04:00'],
    'atravessando a meia-noite' => ['2027-01-31 23:30', '2027-02-01 00:30'],
]);

test('quem encosta antes ou depois passa', function (string $startsAt, string $endsAt): void {
    expect(($this->hold)(($this->quote)($startsAt, $endsAt))->status)->toBe(PartyStatus::Held);
})->with([
    'começa quando a outra acaba' => ['2027-02-01 02:00', '2027-02-01 06:00'],
    'termina quando a outra começa' => ['2027-01-31 14:00', '2027-01-31 20:00'],
]);

test('período que acaba à meia-noite não ocupa o dia seguinte', function (): void {
    ($this->hold)(($this->quote)('2027-03-05 18:00', '2027-03-06 00:00'));

    expect(($this->hold)(($this->quote)('2027-03-06 00:00', '2027-03-06 03:00'))->status)->toBe(PartyStatus::Held);
});

test('remarcar para a madrugada ocupada é recusado, e cancelar libera os dois dias', function (): void {
    $other = ($this->hold)(($this->quote)('2027-02-01 10:00', '2027-02-01 12:00'));
    $reschedule = fn (): Party => resolve(RescheduleParty::class)->handle(
        $other,
        $this->user,
        $this->space->id,
        CarbonImmutable::parse('2027-02-01 01:00'),
        CarbonImmutable::parse('2027-02-01 03:00'),
    );

    expect($reschedule)->toThrow(SpaceUnavailable::class, 'de 31/01/2027 20:00 a 01/02/2027 02:00');

    resolve(CancelParty::class)->handle($this->night, $this->user, 'Cliente desistiu');

    expect($reschedule()->occupancies()->count())->toBe(4);
    $this->command('app:check-integrity')->assertExitCode(0);
});
