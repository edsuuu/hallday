<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\UserRole;
use App\Models\User;
use Database\Seeders\Demo\CalendarDemoSeeder;
use Database\Seeders\Demo\CatalogDemoSeeder;
use Database\Seeders\Demo\ContractDemoSeeder;
use Database\Seeders\Demo\InstallmentsDemoSeeder;
use Database\Seeders\Demo\PartiesDemoSeeder;
use Database\Seeders\Demo\TasksDemoSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

final class DemoSeeder extends Seeder
{
    /**
     * A senha é sorteada a cada execução e só aparece no terminal.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('Dados de demonstração não entram em produção.');

            return;
        }

        if (User::query()->where('email', 'gerente@hallday.test')->exists()) {
            $this->command?->warn('Os dados de demonstração já estão no banco.');

            return;
        }

        $password = Str::password(16, symbols: false);

        foreach (['gerente' => UserRole::Manager, 'atendente' => UserRole::Attendant] as $login => $role) {
            (new User)->forceFill([
                'name' => $role->label().' de demonstração',
                'email' => $login.'@hallday.test',
                'password' => $password,
                'role' => $role,
            ])->save();
        }

        $this->call([
            CatalogDemoSeeder::class,
            PartiesDemoSeeder::class,
            InstallmentsDemoSeeder::class,
            ContractDemoSeeder::class,
            TasksDemoSeeder::class,
            CalendarDemoSeeder::class,
        ]);

        $this->command?->info('Entre com gerente@hallday.test ou atendente@hallday.test. Senha: '.$password);
    }
}
