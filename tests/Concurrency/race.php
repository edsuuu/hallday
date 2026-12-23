<?php

declare(strict_types=1);

// Um dos processos da disputa: php race.php <banco> <festa>
// Escreve [journal_mode, synchronous, fullfsync], espera o arquivo
// <banco>.largada com o instante combinado e tenta reservar. Sai com 0 (reservou),
// 3 (conflito) ou 1 (qualquer erro, inclusive chegar atrasado à largada).

use App\Actions\Parties\HoldParty;
use App\Domain\Exceptions\SpaceUnavailable;
use App\Models\Party;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;

[, $database, $partyId] = $argv;

foreach (['APP_ENV' => 'testing', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $database] as $name => $value) {
    putenv($name.'='.$value);
    $_ENV[$name] = $_SERVER[$name] = $value;
}

require __DIR__.'/../../vendor/autoload.php';

/** @var Application $app */
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$party = Party::query()->findOrFail((int) $partyId);
$user = User::query()->firstOrFail();

echo json_encode([DB::scalar('PRAGMA journal_mode'), DB::scalar('PRAGMA synchronous'), DB::scalar('PRAGMA fullfsync')], JSON_THROW_ON_ERROR)."\n";

try {
    while (! is_file($database.'.largada')) {
        usleep(1000);
        clearstatcache();
    }

    time_sleep_until((float) file_get_contents($database.'.largada'));

    resolve(HoldParty::class)->handle($party, $user, null);
} catch (SpaceUnavailable) {
    exit(3);
} catch (Throwable $throwable) {
    fwrite(STDERR, $throwable::class.': '.$throwable->getMessage());

    exit(1);
}
