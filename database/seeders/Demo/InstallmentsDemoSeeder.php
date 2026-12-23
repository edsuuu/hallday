<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Actions\Installments\GeneratePlan;
use App\Actions\Installments\PayInstallment;
use App\Domain\PartyStatus;
use App\Models\Party;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

final class InstallmentsDemoSeeder extends Seeder
{
    /**
     * A primeira pré-reserva fica com o sinal pago; as outras, com parcelas já
     * vencidas, para o financeiro ter o que mostrar em cada lista.
     */
    public function run(GeneratePlan $generatePlan, PayInstallment $payInstallment): void
    {
        $user = User::query()->where('email', 'gerente@hallday.test')->firstOrFail();
        $today = CarbonImmutable::today();
        $parties = Party::query()->where('status', PartyStatus::Held)->orderBy('id')->get();

        foreach ($parties as $position => $party) {
            $generatePlan->handle($party, $user, 100000, 4, $position === 0 ? $today : $today->subDays(40));

            if ($position === 0) {
                $payInstallment->handle($party->installments()->firstOrFail(), $user, $today, 'pix');
            }
        }
    }
}
