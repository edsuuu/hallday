<?php

declare(strict_types=1);

use App\Actions\Parties\HoldParty;
use App\Domain\PartyStatus;
use App\Models\Contract;
use App\Models\Installment;
use App\Models\Party;
use App\Models\PartyItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

function heldParty(): Party
{
    $party = Party::factory()->has(PartyItem::factory(), 'items')->create();

    return resolve(HoldParty::class)->handle($party, User::factory()->create(), null);
}

test('banco coerente sai com 0', function (): void {
    heldParty();
    Party::factory()->create();

    $this->command('app:check-integrity')->expectsOutputToContain('Tudo certo em 2 festa(s).')->assertExitCode(0);
});

test('acusa cada incoerência com código 1', function (Closure $break, string $message): void {
    $break(heldParty());

    $this->command('app:check-integrity')->expectsOutputToContain($message)->assertExitCode(1);
})->with([
    'slot faltando' => [fn (Party $party) => $party->occupancies()->limit(1)->delete(), 'faltam 1 slot(s)'],
    'orçamento com slots' => [fn (Party $party) => $party->update(['status' => PartyStatus::Quote]), 'sobram 10 slot(s)'],
    'slot em outro espaço' => [fn (Party $party) => $party->update(['space_id' => Party::factory()->create()->space_id]), 'faltam 10 slot(s)'],
    'período fora da grade' => [fn (Party $party) => $party->update(['ends_at' => '2027-03-06 22:45']), 'hora cheia ou meia hora'],
    'centavos quebrados' => [fn () => DB::update('UPDATE party_items SET unit_price_cents = 10.5'), 'unit_price_cents não é um inteiro'],
    'centavos negativos' => [fn () => DB::update('UPDATE spaces SET base_price_cents = -1'), 'base_price_cents não é um inteiro'],
    'total negativo' => [fn (Party $party) => $party->update(['discount_cents' => 250001]), 'total negativo (-R$ 0,01)'],
    'parcelas da confirmada' => [function (Party $party): void {
        $party->update(['status' => PartyStatus::Confirmed]);
        Installment::factory()->for($party)->create(['amount_cents' => 249999]);
    }, 'parcelas somam R$ 2.499,99 e o total é R$ 2.500,00'],
    'parcela paga e cancelada' => [fn (Party $party) => Installment::factory()->for($party)->create(['paid_at' => now(), 'cancelled_at' => now()]), 'parcela 1 está paga e cancelada'],
    'contrato assinado sem confirmar' => [fn (Party $party) => Contract::query()->create([
        'party_id' => $party->id,
        'body' => 'texto',
        'total_cents' => 250000,
        'generated_at' => now(),
        'generated_by' => $party->created_by,
        'signed_at' => now(),
    ]), 'contrato assinado em festa que não foi confirmada'],
]);
