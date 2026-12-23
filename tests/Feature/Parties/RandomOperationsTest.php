<?php

declare(strict_types=1);

use App\Actions\Parties\CancelParty;
use App\Actions\Parties\HoldParty;
use App\Actions\Parties\ReleaseHold;
use App\Actions\Parties\RescheduleParty;
use App\Domain\Exceptions\InvalidTransition;
use App\Domain\Exceptions\SpaceUnavailable;
use App\Domain\PartyStatus;
use App\Models\Occupancy;
use App\Models\Party;
use App\Models\Space;
use App\Models\User;
use Carbon\CarbonImmutable;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * O conferidor não conhece slot nem índice: compara os períodos dois a dois.
 *
 * @param  array<int, array{space: int, start: int, end: int, status: PartyStatus}>  $parties
 */
function overlapsAnother(array $parties, int $id, int $space, int $start, int $end): bool
{
    foreach ($parties as $otherId => $other) {
        if ($otherId === $id || $other['status'] !== PartyStatus::Held || $other['space'] !== $space) {
            continue;
        }

        if ($start < $other['end'] && $other['start'] < $end) {
            return true;
        }
    }

    return false;
}

/**
 * Os períodos que o banco diz estarem ocupados, remontados dos slots.
 *
 * @return array<int, array{space: int, start: int, end: int}>
 */
function occupiedPeriods(): array
{
    $periods = [];

    foreach (Occupancy::query()->orderBy('slot')->get()->groupBy('party_id') as $partyId => $rows) {
        $first = $rows->firstOrFail();
        $last = $rows->last() ?? $first;

        expect($rows->count())->toBe($last->slot - $first->slot + 1)
            ->and($rows->pluck('space_id')->unique()->count())->toBe(1);

        $periods[(int) $partyId] = ['space' => $first->space_id, 'start' => $first->slot * 1800, 'end' => ($last->slot + 1) * 1800];
    }

    ksort($periods);

    return $periods;
}

test('300 operações sorteadas batem com o conferidor par a par', function (): void {
    $random = new Randomizer(new Mt19937(20261222));
    $user = User::factory()->create();
    $spaces = Space::factory()->count(3)->create()->modelKeys();
    $base = CarbonImmutable::parse('2027-01-30 00:00');

    // Janela de três dias, com virada de mês, para os conflitos serem frequentes.
    $period = function () use ($random, $base): array {
        $start = $base->addMinutes(30 * $random->getInt(0, 143));

        return [$start, $start->addMinutes(30 * $random->getInt(1, 24))];
    };

    $parties = [];
    $quote = function () use ($random, $spaces, $period, $user, &$parties): void {
        [$start, $end] = $period();
        $space = (int) $spaces[$random->getInt(0, 2)];
        $party = Party::factory()->create(['space_id' => $space, 'created_by' => $user->id, 'starts_at' => $start, 'ends_at' => $end]);
        $parties[$party->id] = ['space' => $space, 'start' => $start->getTimestamp(), 'end' => $end->getTimestamp(), 'status' => PartyStatus::Quote];
    };

    for ($index = 0; $index < 12; $index++) {
        $quote();
    }

    $seen = [];

    for ($step = 1; $step <= 300; $step++) {
        $alive = array_keys(array_filter($parties, fn (array $party): bool => $party['status'] !== PartyStatus::Cancelled));
        // Uma em cada vinte vai numa festa já cancelada, para provar a recusa.
        $ids = count($alive) === 0 || $random->getInt(1, 20) === 1 ? array_keys($parties) : $alive;
        $id = $ids[$random->getInt(0, count($ids) - 1)];
        $expected = $parties[$id];
        $status = $expected['status'];
        $operation = ['hold', 'hold', 'hold', 'release', 'reschedule', 'reschedule', 'reschedule', 'cancel'][$random->getInt(0, 7)];
        $party = Party::query()->findOrFail($id);
        $outcome = 'ok';

        if ($operation === 'reschedule') {
            [$start, $end] = $period();
            $space = (int) $spaces[$random->getInt(0, 2)];

            if (! in_array($status, [PartyStatus::Quote, PartyStatus::Held], true)) {
                $outcome = 'invalid';
            } elseif ($status === PartyStatus::Held && overlapsAnother($parties, $id, $space, $start->getTimestamp(), $end->getTimestamp())) {
                $outcome = 'conflict';
            } else {
                $expected = ['space' => $space, 'start' => $start->getTimestamp(), 'end' => $end->getTimestamp(), 'status' => $status];
            }

            $run = fn (): Party => resolve(RescheduleParty::class)->handle($party, $user, $space, $start, $end);
        } elseif ($operation === 'hold') {
            if ($status !== PartyStatus::Quote) {
                $outcome = 'invalid';
            } elseif (overlapsAnother($parties, $id, $expected['space'], $expected['start'], $expected['end'])) {
                $outcome = 'conflict';
            } else {
                $expected['status'] = PartyStatus::Held;
            }

            $run = fn (): Party => resolve(HoldParty::class)->handle($party, $user, null);
        } elseif ($operation === 'release') {
            if ($status !== PartyStatus::Held) {
                $outcome = 'invalid';
            } else {
                $expected['status'] = PartyStatus::Quote;
            }

            $run = fn (): Party => resolve(ReleaseHold::class)->handle($party, $user);
        } else {
            if ($status === PartyStatus::Cancelled) {
                $outcome = 'invalid';
            } else {
                $expected['status'] = PartyStatus::Cancelled;
            }

            $run = fn (): Party => resolve(CancelParty::class)->handle($party, $user, 'Sorteio');
        }

        try {
            $run();
            $actual = 'ok';
        } catch (SpaceUnavailable) {
            $actual = 'conflict';
        } catch (InvalidTransition) {
            $actual = 'invalid';
        }

        $context = sprintf('passo %d, %s na festa %d em "%s"', $step, $operation, $id, $status->label());
        expect($actual)->toBe($outcome, $context);

        $parties[$id] = $expected;
        $seen[$operation.' '.$outcome] = ($seen[$operation.' '.$outcome] ?? 0) + 1;

        $stored = [];

        foreach (Party::query()->orderBy('id')->get() as $row) {
            $stored[$row->id] = ['space' => $row->space_id, 'start' => $row->starts_at->getTimestamp(), 'end' => $row->ends_at->getTimestamp(), 'status' => $row->status];
        }

        expect($stored)->toEqual($parties, $context);

        $held = array_filter($parties, fn (array $party): bool => $party['status'] === PartyStatus::Held);
        $occupied = occupiedPeriods();

        expect($occupied)->toBe(array_map(fn (array $party): array => ['space' => $party['space'], 'start' => $party['start'], 'end' => $party['end']], $held), $context);

        foreach ($occupied as $partyId => $taken) {
            expect(overlapsAnother($parties, $partyId, $taken['space'], $taken['start'], $taken['end']))->toBeFalse($context);
        }

        // Repõe a cancelada para o sorteio não acabar só em recusas.
        if ($operation === 'cancel' && $outcome === 'ok') {
            $quote();
        }
    }

    // A semente tem de passar por todos os desfechos; se deixar de passar, o teste não prova nada.
    expect(array_keys($seen))->toContain(
        'hold ok', 'hold conflict', 'hold invalid',
        'release ok', 'release invalid',
        'reschedule ok', 'reschedule conflict', 'reschedule invalid',
        'cancel ok', 'cancel invalid',
    );

    $this->command('app:check-integrity')->assertExitCode(0);
});
