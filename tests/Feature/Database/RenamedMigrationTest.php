<?php

declare(strict_types=1);

use App\Models\Party;
use Illuminate\Support\Facades\DB;

test('quem instalou com o nome antigo da migration atualiza sem perder dados', function (): void {
    $party = Party::factory()->create();

    DB::table('migrations')->where('migration', 'like', '%_create_hallday_tables')->delete();

    $this->command('migrate --force')->assertSuccessful()->execute();

    expect(Party::query()->whereKey($party->id)->exists())->toBeTrue()
        ->and(DB::table('migrations')->where('migration', 'like', '%_create_hallday_tables')->exists())->toBeTrue();
});
