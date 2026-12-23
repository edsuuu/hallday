<?php

declare(strict_types=1);

namespace Tests\Browser;

use App\Actions\Contracts\GenerateContract;
use App\Actions\Installments\GeneratePlan;
use App\Actions\Installments\PayInstallment;
use App\Actions\Parties\CancelParty;
use App\Actions\Parties\CreateQuote;
use App\Actions\Parties\HoldParty;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Party;
use App\Models\Space;
use App\Models\TaskTemplate;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoSeeder;
use Illuminate\Database\Seeder;

/**
 * Os dados de exemplo mais o que aperta uma tela: nome sem espaço, valor alto,
 * lista de várias páginas, dia lotado e plano de 60 parcelas.
 */
final class ScreensSeeder extends Seeder
{
    private const string PASSWORD = 'senha-de-teste';

    private const string LONG_WORD = 'Anticonstitucionalissimamentereunidos';

    public function run(
        CreateQuote $createQuote,
        HoldParty $holdParty,
        GeneratePlan $generatePlan,
        PayInstallment $payInstallment,
        GenerateContract $generateContract,
        CancelParty $cancelParty,
    ): void {
        $this->call(DemoSeeder::class);

        $today = CarbonImmutable::today();
        $manager = User::query()->where('email', 'gerente@hallday.test')->firstOrFail();
        $attendant = User::query()->where('email', 'atendente@hallday.test')->firstOrFail();

        $manager->forceFill(['password' => self::PASSWORD])->save();
        $attendant->forceFill(['password' => self::PASSWORD, 'name' => 'Maria Aparecida dos Santos de Vasconcellos Superlongosobrenomesemespaco'])->save();
        User::factory()->withTwoFactor()->create([
            'name' => 'Pessoa com dois fatores',
            'email' => 'fatores@hallday.test',
            'password' => self::PASSWORD,
            // Cada caso do Playwright gasta um código.
            'two_factor_recovery_codes' => encrypt(json_encode(array_map(static fn (int $number): string => 'codigo-teste-'.$number, range(0, 7)), JSON_THROW_ON_ERROR)),
        ]);
        User::factory()->create(['name' => 'Pessoa Desativada', 'email' => 'desativada@hallday.test', 'active' => false]);

        $customer = Customer::query()->create([
            'name' => 'Associação dos Moradores e Amigos do Bairro Jardim das '.self::LONG_WORD.' do Vale',
            'phone' => '+55 (11) 90000-0009 ramal 12345',
            'email' => 'diretoria.de.eventos.e.confraternizacoes@associacao-muito-comprida.example.com',
            'notes' => 'Prefere contato à tarde.',
        ]);

        foreach (range(1, 45) as $number) {
            Customer::query()->create(['name' => 'Cliente fictício '.$number, 'phone' => sprintf('(11) 90000-1%03d', $number)]);
        }

        $space = Space::query()->create(['name' => 'Terraço panorâmico do pavimento superior com '.self::LONG_WORD, 'capacity' => 1200, 'base_price_cents' => 123456789]);
        Space::query()->create(['name' => 'Porão', 'capacity' => 10, 'base_price_cents' => 1, 'active' => false]);
        Package::query()->create(['name' => 'Pacote '.self::LONG_WORD.' com tudo incluído', 'description' => str_repeat('Entrada, jantar, sobremesa e bebidas. ', 8), 'price_cents' => 99999999, 'per_guest' => true]);
        Package::query()->create(['name' => 'Fora de linha', 'price_cents' => 100, 'active' => false]);
        TaskTemplate::query()->create(['title' => 'Conferir '.self::LONG_WORD.' com o fornecedor de som, luz e gerador', 'days_before' => 365]);
        TaskTemplate::query()->create(['title' => 'Tarefa aposentada', 'days_before' => 2, 'active' => false]);

        // Confirmada que já começou: a única que se marca como realizada.
        Party::query()->where('title', 'Jantar de fim de ano')->update(['starts_at' => $today->subDays(3)->setTime(19, 30), 'ends_at' => $today->subDays(3)->setTime(23, 30)]);

        $quote = fn (string $title, CarbonImmutable $startsAt, int $hours, int $items = 1): array => [
            'customer_id' => $customer->id,
            'space_id' => $space->id,
            'title' => $title,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->addHours($hours),
            'guests' => 1200,
            'discount_cents' => 1234567,
            'notes' => str_repeat('Levar gerador e conferir a carga elétrica antes da montagem. ', 6),
            'items' => array_map(static fn (int $number): array => [
                'description' => $number === 1 ? 'Locação: '.$space->name : 'Extra '.$number.' de '.self::LONG_WORD,
                'unit_price_cents' => 123456789,
            ], range(1, $items)),
        ];

        $full = $createQuote->handle($manager, $quote('Confraternização de encerramento da Associação dos '.self::LONG_WORD.' do Vale do Paraíba', $today->setTime(8, 0), 66, 12));
        $holdParty->handle($full, $manager, $today->subDay());
        $generatePlan->handle($full, $manager, 12345678, 60, $today->subMonths(3));

        foreach ($full->installments()->orderBy('number')->limit(2)->get() as $installment) {
            $payInstallment->handle($installment, $manager, $today, 'pix');
        }

        $generateContract->handle($full, $manager);

        foreach (range(1, 14) as $number) {
            $full->tasks()->create([
                'title' => $number === 1 ? 'Conferir '.self::LONG_WORD.' com o fornecedor de som, luz e gerador' : 'Tarefa '.$number,
                'due_date' => $today->addDays($number - 7),
                'assignee_id' => $number % 2 === 1 ? $attendant->id : null,
                'done_at' => $number % 5 === 0 ? $today : null,
                'done_by' => $number % 5 === 0 ? $attendant->id : null,
            ]);
        }

        $cancelled = $createQuote->handle($manager, $quote('Festa cancelada', $today->addDays(40)->setTime(18, 0), 4));
        $cancelParty->handle($cancelled, $manager, str_repeat('O cliente mudou de cidade e desistiu. ', 10));

        // Sete orçamentos no mesmo dia: o dia mais cheio que o calendário mostra.
        foreach (range(1, 7) as $number) {
            $createQuote->handle($manager, $quote('Visita '.$number, $today->addDays(2)->setTime(8 + $number, 0), 1));
        }

        // Além da primeira página da lista de festas.
        foreach (range(1, 20) as $number) {
            $createQuote->handle($manager, $quote('Orçamento '.$number, $today->addDays(60 + $number)->setTime(18, 0), 4));
        }
    }
}
