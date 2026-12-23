<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Actions\Parties\CreateQuote;
use App\Actions\Parties\HoldParty;
use App\Models\Customer;
use App\Models\Space;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

final class PartiesDemoSeeder extends Seeder
{
    /**
     * As datas partem de hoje para o calendário nunca abrir vazio. A última é um
     * orçamento no mesmo horário da primeira: reservar mostra o conflito.
     */
    public function run(CreateQuote $createQuote, HoldParty $holdParty): void
    {
        $user = User::query()->where('email', 'gerente@hallday.test')->firstOrFail();
        $spaces = Space::query()->orderBy('id')->get();
        $customers = Customer::query()->orderBy('id')->get();
        $saturday = CarbonImmutable::today()->next(CarbonImmutable::SATURDAY);

        $parties = [
            ['Aniversário de 15 anos', 0, 0, $saturday->setTime(20, 0), $saturday->addDay()->setTime(2, 0), 120, true],
            ['Encontro da família', 1, 1, $saturday->subDay()->setTime(18, 0), $saturday->addDay()->setTime(12, 0), 80, true],
            ['Confraternização da empresa', 2, 0, $saturday->addDays(6)->setTime(19, 0), $saturday->addDays(6)->setTime(23, 30), 200, false],
            ['Casamento', 1, 0, $saturday->setTime(18, 0), $saturday->setTime(23, 0), 150, false],
        ];

        foreach ($parties as [$title, $customer, $space, $startsAt, $endsAt, $guests, $held]) {
            $party = $createQuote->handle($user, [
                'customer_id' => $customers[$customer]->id,
                'space_id' => $spaces[$space]->id,
                'title' => $title,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'guests' => $guests,
                'quote_valid_until' => CarbonImmutable::today()->addDays(15),
                'items' => [
                    ['description' => 'Locação: '.$spaces[$space]->name, 'unit_price_cents' => $spaces[$space]->base_price_cents],
                    ['description' => 'Buffet completo', 'unit_price_cents' => 8990, 'per_guest' => true],
                ],
            ]);

            if ($held) {
                $holdParty->handle($party, $user, CarbonImmutable::today()->addDays(7));
            }
        }
    }
}
