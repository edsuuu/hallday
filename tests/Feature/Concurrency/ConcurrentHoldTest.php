<?php

declare(strict_types=1);

use App\Domain\PartyStatus;
use App\Models\Occupancy;
use App\Models\Party;
use App\Models\Space;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

/**
 * Os processos abrem o próprio arquivo de banco: a memória do teste não se divide.
 */
beforeEach(function (): void {
    // Os processos usam o relógio de verdade, e a data das festas sai dele.
    $this->travelBack();
    $this->database = storage_path('framework/testing/disputa-'.bin2hex(random_bytes(6)).'.sqlite');
    touch($this->database);
    Config::set('database.connections.race', ['database' => $this->database] + Config::array('database.connections.sqlite'));
    $this->original = DB::getDefaultConnection();
    DB::setDefaultConnection('race');
    Artisan::call('migrate', ['--database' => 'race', '--force' => true]);
});

afterEach(function (): void {
    DB::purge('race');
    DB::setDefaultConnection($this->original);
    array_map(unlink(...), glob($this->database.'*') ?: []);
});

/**
 * @param  list<Party>  $parties
 * @return array{codes: array<int, int>, errors: string}
 */
function race(string $database, array $parties): array
{
    $processes = [];

    foreach ($parties as $party) {
        $process = new Process([PHP_BINARY, base_path('tests/Concurrency/race.php'), $database, (string) $party->id], timeout: 120);
        $process->start();
        $processes[] = $process;
    }

    foreach ($processes as $process) {
        $process->waitUntil(fn (string $type, string $output): bool => str_contains($output, "\n"));
        expect($process->getOutput())->toBe('["wal",2,1]'."\n", $process->getErrorOutput());
    }

    file_put_contents($database.'.combinando', sprintf('%.6F', microtime(true) + 1));
    rename($database.'.combinando', $database.'.largada');

    $codes = [];
    $errors = '';

    foreach ($processes as $process) {
        $codes[] = $process->wait();
        $errors .= $process->getErrorOutput();
    }

    return ['codes' => array_count_values($codes), 'errors' => $errors];
}

test('20 processos sobrepostos: 1 reserva, 19 conflitos, nenhum outro erro', function (): void {
    $user = User::factory()->create();
    $space = Space::factory()->create();
    $parties = [];

    for ($index = 0; $index < 20; $index++) {
        $startsAt = CarbonImmutable::parse('tomorrow 18:00')->addMinutes(30 * ($index % 4));
        $parties[] = Party::factory()->for($space)->for($user, 'creator')->create(['starts_at' => $startsAt, 'ends_at' => $startsAt->addHours(6)]);
    }

    $result = race($this->database, $parties);

    expect($result['errors'])->toBe('')
        ->and($result['codes'][0] ?? 0)->toBe(1)
        ->and($result['codes'][3] ?? 0)->toBe(19)
        ->and(Party::query()->where('status', PartyStatus::Held)->count())->toBe(1)
        ->and(Occupancy::query()->count())->toBe(12);

    $this->command('app:check-integrity')->assertSuccessful();
});

test('20 processos em períodos separados: 20 reservas', function (): void {
    $user = User::factory()->create();
    $space = Space::factory()->create();
    $parties = [];

    for ($index = 0; $index < 20; $index++) {
        $startsAt = CarbonImmutable::parse('tomorrow')->addHours(6 * $index);
        $parties[] = Party::factory()->for($space)->for($user, 'creator')->create(['starts_at' => $startsAt, 'ends_at' => $startsAt->addHours(6)]);
    }

    $result = race($this->database, $parties);

    expect($result['errors'])->toBe('')
        ->and($result['codes'])->toBe([0 => 20])
        ->and(Party::query()->where('status', PartyStatus::Held)->count())->toBe(20)
        ->and(Occupancy::query()->count())->toBe(240);

    $this->command('app:check-integrity')->assertSuccessful();
});
