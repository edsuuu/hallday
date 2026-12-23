<?php
// Protótipo descartável: N processos disputam o mesmo espaço no mesmo horário.
// Resultado em docs/arquitetura.md, "Protótipo que derrubou o risco".
//
// Rodar numa pasta temporária, com este arquivo copiado para ela:
//   composer require illuminate/database:13.49.0 illuminate/events:13.49.0
//   php disputa.php <ingenuo|indice> <DEFERRED|IMMEDIATE> <processos>
//   LER_ANTES=1 php disputa.php indice DEFERRED 24      (lê antes de escrever, como a action real)
//   SINCRONO=FULL FULLFSYNC=1 LER_ANTES=1 php disputa.php indice IMMEDIATE 24   (como a v1 configura o banco)
declare(strict_types=1);
require __DIR__.'/vendor/autoload.php';

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\UniqueConstraintViolationException;

[$script, $guard, $transactionMode, $processes] = $argv + [null, 'indice', 'IMMEDIATE', 24];
$processes = (int) $processes;
$file = __DIR__."/disputa-$guard-$transactionMode.sqlite";
array_map('unlink', glob($file.'*'));
touch($file);

function connect(string $file, string $transactionMode): Capsule
{
    $capsule = new Capsule();
    $capsule->addConnection([
        'driver' => 'sqlite', 'database' => $file, 'foreign_key_constraints' => true,
        'busy_timeout' => 5000, 'journal_mode' => 'WAL', 'synchronous' => getenv('SINCRONO') ?: 'NORMAL',
        'transaction_mode' => $transactionMode, 'pragmas' => getenv('FULLFSYNC') ? ['fullfsync' => 1] : [],
    ]);
    $capsule->setAsGlobal();
    return $capsule;
}

$schema = connect($file, $transactionMode)->getConnection();
$schema->statement('CREATE TABLE events (id INTEGER PRIMARY KEY, space_id INT NOT NULL, first_slot INT NOT NULL, last_slot INT NOT NULL)');
$schema->statement('CREATE TABLE occupancies (space_id INT NOT NULL, slot INT NOT NULL, event_id INT NOT NULL REFERENCES events(id))');
if ($guard === 'indice') {
    $schema->statement('CREATE UNIQUE INDEX occupancies_space_slot ON occupancies (space_id, slot)');
}
$schema->disconnect();

$startAt = microtime(true) + 1.0;
$children = [];
for ($index = 0; $index < $processes; $index++) {
    $pid = pcntl_fork();
    if ($pid !== 0) { $children[] = $pid; continue; }

    $connection = connect($file, $transactionMode)->getConnection();
    $connection->getPdo();
    time_sleep_until($startAt);
    $results = [];
    // Espaço 1: todos os pedidos se sobrepõem (inícios 100,102,104,106; 8 slots cada). Só um pode ganhar.
    // Espaço 2: pedidos disjuntos. Todos têm de ganhar.
    $requests = [[1, 100 + ($index % 4) * 2, 8], [2, $index * 10, 8]];
    foreach ($requests as [$spaceId, $firstSlot, $length]) {
        $slots = range($firstSlot, $firstSlot + $length - 1);
        try {
            $connection->transaction(function () use ($connection, $guard, $spaceId, $slots): void {
                if ($guard === 'ingenuo' && $connection->table('occupancies')->where('space_id', $spaceId)->whereIn('slot', $slots)->exists()) {
                    throw new RuntimeException('ocupado');
                }
                if (getenv("LER_ANTES")) { $connection->table("events")->where("space_id", $spaceId)->count(); }
                $eventId = $connection->table('events')->insertGetId(['space_id' => $spaceId, 'first_slot' => $slots[0], 'last_slot' => end($slots)]);
                usleep(2000);
                $connection->table('occupancies')->insert(array_map(fn (int $slot): array => ['space_id' => $spaceId, 'slot' => $slot, 'event_id' => $eventId], $slots));
            });
            $results[] = "$spaceId:ganhou";
        } catch (UniqueConstraintViolationException) {
            $results[] = "$spaceId:perdeu-indice";
        } catch (RuntimeException $exception) {
            $results[] = "$spaceId:".($exception->getMessage() === 'ocupado' ? 'perdeu-consulta' : 'erro '.substr($exception->getMessage(), 0, 60));
        } catch (Throwable $exception) {
            $results[] = "$spaceId:erro ".substr($exception->getMessage(), 0, 60);
        }
    }
    file_put_contents($file.'.resultado', implode("\n", $results)."\n", FILE_APPEND | LOCK_EX);
    exit(0);
}
foreach ($children as $pid) { pcntl_waitpid($pid, $status); }

$tally = array_count_values(file($file.'.resultado', FILE_IGNORE_NEW_LINES));
ksort($tally);
$check = connect($file, $transactionMode)->getConnection();
$doubleSlots = count($check->select('SELECT 1 FROM occupancies GROUP BY space_id, slot HAVING COUNT(*) > 1'));
$overlappingPairs = $check->selectOne('SELECT COUNT(*) AS total FROM events a JOIN events b ON a.space_id = b.space_id AND a.id < b.id AND a.first_slot <= b.last_slot AND b.first_slot <= a.last_slot')->total;
$incomplete = $check->selectOne('SELECT COUNT(*) AS total FROM events e WHERE (SELECT COUNT(*) FROM occupancies o WHERE o.event_id = e.id) <> e.last_slot - e.first_slot + 1')->total;
$eventsSpace1 = $check->table('events')->where('space_id', 1)->count();
$eventsSpace2 = $check->table('events')->where('space_id', 2)->count();
printf("%-8s %-9s processos=%d | espaco1 eventos=%d | espaco2 eventos=%d | slots em dobro=%d | pares sobrepostos=%d | eventos incompletos=%d\n  %s\n",
    $guard, $transactionMode, $processes, $eventsSpace1, $eventsSpace2, $doubleSlots, $overlappingPairs, $incomplete, json_encode($tally, JSON_UNESCAPED_UNICODE));
