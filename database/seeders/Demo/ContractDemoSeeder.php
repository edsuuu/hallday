<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Actions\Contracts\GenerateContract;
use App\Domain\PartyStatus;
use App\Models\Party;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

final class ContractDemoSeeder extends Seeder
{
    /**
     * Deixa a primeira pré-reserva com contrato gerado, pronta para registrar a
     * assinatura. O plano de parcelas já veio do seeder anterior.
     */
    public function run(GenerateContract $generateContract): void
    {
        Setting::query()->updateOrCreate(['key' => 'company_name'], ['value' => 'Salão de Demonstração']);

        $user = User::query()->where('email', 'gerente@hallday.test')->firstOrFail();
        $party = Party::query()->where('status', PartyStatus::Held)->orderBy('id')->firstOrFail();

        $generateContract->handle($party, $user);
    }
}
