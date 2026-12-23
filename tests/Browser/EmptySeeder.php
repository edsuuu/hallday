<?php

declare(strict_types=1);

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * O sistema no primeiro dia: só o gerente. Com o mesmo id do gerente da outra
 * base, a sessão aberta lá também vale aqui.
 */
final class EmptySeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->manager()->create(['name' => 'Gerente', 'email' => 'gerente@hallday.test']);
    }
}
