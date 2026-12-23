<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Actions\Contracts\GenerateContract;
use App\Actions\Installments\GeneratePlan;
use App\Actions\Installments\PayInstallment;
use App\Actions\Parties\CompleteParty;
use App\Actions\Parties\ConfirmParty;
use App\Actions\Parties\CreateQuote;
use App\Actions\Parties\HoldParty;
use App\Domain\PartyStatus;
use App\Models\Customer;
use App\Models\Space;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

final class CalendarDemoSeeder extends Seeder
{
    /**
     * Enche as semanas em volta das festas principais, com todas as situações.
     * O dia é contado a partir do próximo sábado, que já tem as festas dele.
     */
    public function run(
        CreateQuote $createQuote,
        HoldParty $holdParty,
        GeneratePlan $generatePlan,
        PayInstallment $payInstallment,
        GenerateContract $generateContract,
        ConfirmParty $confirmParty,
        CompleteParty $completeParty,
    ): void {
        $user = User::query()->where('email', 'gerente@hallday.test')->firstOrFail();
        $spaces = Space::query()->orderBy('id')->get();
        $customers = Customer::query()->orderBy('id')->get();
        $today = CarbonImmutable::today();
        $saturday = $today->next(CarbonImmutable::SATURDAY);

        $parties = [
            ['Batizado do Theo', 0, 1, -20, '11:00', 5, 60, PartyStatus::Done],
            ['Formatura de Enfermagem', 2, 0, -14, '20:00', 7, 220, PartyStatus::Done],
            ['Bodas de prata', 1, 1, -13, '12:00', 5, 90, PartyStatus::Done],
            ['Chá de bebê da Lia', 0, 1, -9, '15:00', 4, 45, PartyStatus::Quote],
            ['Feira de noivas', 2, 0, -8, '14:00', 52, 180, PartyStatus::Done],
            ['Jantar de fim de ano', 2, 0, 5, '19:30', 4, 140, PartyStatus::Confirmed],
            ['Aniversário de 80 anos', 1, 1, 8, '12:00', 6, 70, PartyStatus::Confirmed],
            ['Casamento de Bia e Caio', 0, 0, 14, '17:00', 9, 200, PartyStatus::Confirmed],
            ['Encontro de corais', 2, 1, 20, '18:00', 42, 110, PartyStatus::Confirmed],
            ['Festa junina fora de época', 1, 0, 21, '16:00', 7, 160, PartyStatus::Quote],
        ];

        foreach ($parties as [$title, $customer, $space, $day, $time, $hours, $guests, $status]) {
            $startsAt = $saturday->addDays($day)->setTimeFromTimeString($time);

            $party = $createQuote->handle($user, [
                'customer_id' => $customers[$customer]->id,
                'space_id' => $spaces[$space]->id,
                'title' => $title,
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->addHours($hours),
                'guests' => $guests,
                'items' => [
                    ['description' => 'Locação: '.$spaces[$space]->name, 'unit_price_cents' => $spaces[$space]->base_price_cents],
                    ['description' => 'Buffet completo', 'unit_price_cents' => 8990, 'per_guest' => true],
                ],
            ]);

            if ($status === PartyStatus::Quote) {
                continue;
            }

            $holdParty->handle($party, $user, null);
            $generatePlan->handle($party, $user, 100000, 1, $today);

            foreach ($party->installments()->get() as $installment) {
                if ($status === PartyStatus::Done || $installment->number === 1) {
                    $payInstallment->handle($installment, $user, $today, 'pix');
                }
            }

            $generateContract->handle($party, $user);
            $confirmParty->handle($party, $user, $today, null);

            if ($status === PartyStatus::Done) {
                $party->tasks()->update(['done_at' => $today, 'done_by' => $user->id]);
                $completeParty->handle($party, $user);
            }
        }
    }
}
