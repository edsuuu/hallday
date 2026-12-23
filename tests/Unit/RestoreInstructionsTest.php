<?php

declare(strict_types=1);

// O bloco de restauração é colado inteiro no terminal: sem a cópia, o -wal não pode sumir.
it('keeps the WAL when the copy is missing and drops it after restoring', function (string $readme): void {
    preg_match('/```bash\n(cp database\/copia\.sqlite.*?)```/s', (string) file_get_contents(dirname(__DIR__, 2).'/'.$readme), $block);

    $command = $block[1] ?? '';

    expect($command)->not->toBeEmpty();

    $folder = sys_get_temp_dir().'/hallday-restore-'.bin2hex(random_bytes(6));
    mkdir($folder.'/database', recursive: true);

    $files = ['database.sqlite', 'database.sqlite-wal', 'database.sqlite-shm'];

    foreach ($files as $file) {
        file_put_contents("{$folder}/database/{$file}", 'antigo');
    }

    $restore = fn (): string|false => exec('cd '.escapeshellarg($folder).' && { '.$command.'} 2>&1');

    try {
        $restore();

        foreach ($files as $file) {
            expect("{$folder}/database/{$file}")->toBeFile();
        }

        file_put_contents("{$folder}/database/copia.sqlite", 'copia');
        $restore();

        expect(file_get_contents("{$folder}/database/database.sqlite"))->toBe('copia')
            ->and("{$folder}/database/database.sqlite-wal")->not->toBeFile()
            ->and("{$folder}/database/database.sqlite-shm")->not->toBeFile();
    } finally {
        array_map(unlink(...), glob("{$folder}/database/*") ?: []);
        rmdir("{$folder}/database");
        rmdir($folder);
    }
})->with(['README.md', 'README.en.md']);
