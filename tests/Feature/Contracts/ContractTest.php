<?php

declare(strict_types=1);

use App\Actions\Contracts\GenerateContract;
use App\Actions\Installments\GeneratePlan;
use App\Actions\Installments\PayInstallment;
use App\Actions\Installments\UpdateInstallment;
use App\Actions\Parties\ConfirmParty;
use App\Actions\Parties\HoldParty;
use App\Actions\Parties\UpdateQuote;
use App\Domain\ContractRenderer;
use App\Domain\Exceptions\InvalidTransition;
use App\Domain\Exceptions\PlanMismatch;
use App\Domain\PartyStatus;
use App\Livewire\Parties\ContractPanel;
use App\Livewire\Settings\ContractTemplate;
use App\Models\Contract;
use App\Models\Party;
use App\Models\PartyItem;
use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

/**
 * Pré-reserva de R$ 3.000,00 (R$ 2.000,00 de locação e R$ 10,00 por convidado)
 * com o plano de parcelas já somando o total.
 */
function partyReadyForContract(User $actor): Party
{
    $party = Party::factory()->create(['guests' => 100, 'title' => 'Aniversário da Lia']);
    PartyItem::factory()->for($party)->create(['description' => 'Locação', 'quantity' => 1, 'unit_price_cents' => 200000, 'per_guest' => false]);
    PartyItem::factory()->for($party)->create(['description' => 'Buffet', 'unit_price_cents' => 1000, 'per_guest' => true, 'position' => 1]);

    resolve(HoldParty::class)->handle($party, $actor, null);
    resolve(GeneratePlan::class)->handle($party, $actor, 50000, 2, CarbonImmutable::today()->addMonth());

    return $party->refresh();
}

function useTemplate(string $template): void
{
    Setting::query()->updateOrCreate(['key' => 'contract_template'], ['value' => $template]);
}

beforeEach(function (): void {
    $this->actor = User::factory()->create();
});

test('o contrato sai com os dados reais da festa', function (): void {
    Setting::query()->create(['key' => 'company_name', 'value' => 'Salão Aurora']);
    $party = partyReadyForContract($this->actor);

    $contract = resolve(GenerateContract::class)->handle($party, $this->actor);

    expect($contract->total_cents)->toBe(300000)
        ->and($contract->body)->toContain(
            'Salão Aurora',
            $party->customer->name,
            $party->space->name,
            'Aniversário da Lia',
            '06/03/2027',
            '18:00',
            'Locação: 1 x R$ 2.000,00 = R$ 2.000,00',
            'Buffet: 100 x R$ 10,00 = R$ 1.000,00',
            'R$ 3.000,00',
            'Parcela 1, vence em',
            'R$ 1.250,00',
        )
        ->not->toContain('{{');
});

test('mudar o modelo depois não muda o contrato gerado', function (): void {
    $party = partyReadyForContract($this->actor);
    useTemplate('Versão um {{total}}');
    resolve(GenerateContract::class)->handle($party, $this->actor);

    useTemplate('Versão dois {{total}}');

    expect(Contract::query()->sole()->body)->toBe('Versão um R$ 3.000,00');
});

test('gerar de novo antes da assinatura substitui o texto', function (): void {
    $party = partyReadyForContract($this->actor);
    useTemplate('Versão um');
    resolve(GenerateContract::class)->handle($party, $this->actor);
    useTemplate('Versão dois');
    resolve(GenerateContract::class)->handle($party, $this->actor);

    expect(Contract::query()->sole()->body)->toBe('Versão dois');
});

test('contrato assinado não é gerado de novo e o texto fica igual', function (PartyStatus $status): void {
    $party = partyReadyForContract($this->actor);
    useTemplate('Original');
    resolve(GenerateContract::class)->handle($party, $this->actor);
    resolve(ConfirmParty::class)->handle($party, $this->actor, CarbonImmutable::today(), null);
    // Em "held" só se chega aqui por fora das actions: a assinatura segura sozinha.
    $party->refresh()->update(['status' => $status]);
    useTemplate('Outro');

    expect(fn () => resolve(GenerateContract::class)->handle($party, $this->actor))->toThrow(InvalidTransition::class)
        ->and(Contract::query()->sole()->body)->toBe('Original');
})->with([PartyStatus::Confirmed, PartyStatus::Held]);

test('gerar fora de pré-reserva é recusado', function (PartyStatus $status): void {
    $party = partyReadyForContract($this->actor);
    $party->update(['status' => $status]);

    expect(fn () => resolve(GenerateContract::class)->handle($party, $this->actor))->toThrow(InvalidTransition::class)
        ->and(Contract::query()->count())->toBe(0);
})->with([PartyStatus::Quote, PartyStatus::Confirmed, PartyStatus::Done, PartyStatus::Cancelled]);

test('parcelas que não somam o total impedem o contrato', function (): void {
    $party = partyReadyForContract($this->actor);
    resolve(UpdateInstallment::class)->handle($party->installments()->firstOrFail(), $this->actor, CarbonImmutable::today(), 49999);

    expect(fn () => resolve(GenerateContract::class)->handle($party, $this->actor))->toThrow(PlanMismatch::class)
        ->and(Contract::query()->count())->toBe(0);
});

test('parcela alterada depois do contrato recusa a confirmação, mesmo com modelo sem total nem parcelas', function (): void {
    $party = partyReadyForContract($this->actor);
    useTemplate('Contrato de {{cliente.nome}}.');
    resolve(GenerateContract::class)->handle($party, $this->actor);
    resolve(UpdateInstallment::class)->handle($party->installments()->firstOrFail(), $this->actor, CarbonImmutable::today(), 49999);

    expect(fn () => resolve(ConfirmParty::class)->handle($party, $this->actor, CarbonImmutable::today(), null))
        ->toThrow(PlanMismatch::class, 'gere de novo')
        ->and($party->refresh()->status)->toBe(PartyStatus::Held)
        ->and(Contract::query()->sole()->signed_at)->toBeNull();
});

test('convidados alterados depois do contrato recusam a confirmação', function (bool $redoPlan): void {
    $party = partyReadyForContract($this->actor);
    useTemplate('Contrato de {{cliente.nome}}.');
    resolve(GenerateContract::class)->handle($party, $this->actor);
    resolve(UpdateQuote::class)->handle($party, $this->actor, ['guests' => 101]);

    if ($redoPlan) {
        resolve(GeneratePlan::class)->handle($party, $this->actor, 0, 1, CarbonImmutable::today());
    }

    expect(fn () => resolve(ConfirmParty::class)->handle($party, $this->actor, CarbonImmutable::today(), null))
        ->toThrow(PlanMismatch::class, 'gere de novo')
        ->and($party->refresh()->status)->toBe(PartyStatus::Held);
})->with(['plano antigo' => false, 'plano refeito' => true]);

test('mudança só no vencimento também recusa, pelo texto', function (): void {
    $party = partyReadyForContract($this->actor);
    resolve(GenerateContract::class)->handle($party, $this->actor);
    resolve(UpdateInstallment::class)->handle($party->installments()->firstOrFail(), $this->actor, CarbonImmutable::today()->addYear(), 50000);

    expect(fn () => resolve(ConfirmParty::class)->handle($party, $this->actor, CarbonImmutable::today(), null))
        ->toThrow(PlanMismatch::class);
});

test('parcelas mexidas com a mesma soma recusam a confirmação, mesmo sem {{parcelas}} no modelo', function (int $signal, int $second, int $monthsLater): void {
    $party = partyReadyForContract($this->actor);
    useTemplate('Contrato {{cliente.nome}} {{total}}');
    resolve(GenerateContract::class)->handle($party, $this->actor);

    [$first, $next] = $party->installments()->orderBy('number')->get()->all();
    resolve(UpdateInstallment::class)->handle($first, $this->actor, $first->due_date, $signal);
    resolve(UpdateInstallment::class)->handle($next, $this->actor, $next->due_date->addMonths($monthsLater), $second);

    expect(fn () => resolve(ConfirmParty::class)->handle($party, $this->actor, CarbonImmutable::today(), null))
        ->toThrow(PlanMismatch::class, 'gere de novo')
        ->and($party->refresh()->status)->toBe(PartyStatus::Held)
        ->and(Contract::query()->sole()->signed_at)->toBeNull();
})->with([
    'valores realocados' => [10000, 165000, 0],
    'só o vencimento' => [50000, 125000, 24],
]);

test('receber o sinal e passar do dia não desatualizam o contrato', function (): void {
    $party = partyReadyForContract($this->actor);
    resolve(GenerateContract::class)->handle($party, $this->actor);
    resolve(PayInstallment::class)->handle($party->installments()->firstOrFail(), $this->actor, CarbonImmutable::now(), 'pix');
    $this->travel(3)->days();

    resolve(ConfirmParty::class)->handle($party, $this->actor, CarbonImmutable::today(), 'Assinado no balcão');

    expect($party->refresh()->status)->toBe(PartyStatus::Confirmed)
        ->and($party->hold_until)->toBeNull()
        ->and(Contract::query()->sole()->signed_note)->toBe('Assinado no balcão');
});

test('assinatura no futuro é recusada', function (): void {
    $party = partyReadyForContract($this->actor);
    resolve(GenerateContract::class)->handle($party, $this->actor);

    expect(fn () => resolve(ConfirmParty::class)->handle($party, $this->actor, CarbonImmutable::tomorrow(), null))
        ->toThrow(ValidationException::class);
});

test('confirmar com a tela mostrando um contrato que já foi trocado é recusado', function (): void {
    $party = partyReadyForContract($this->actor);
    useTemplate('Versão um');
    resolve(GenerateContract::class)->handle($party, $this->actor);
    $panel = Livewire::actingAs($this->actor)->test(ContractPanel::class, ['partyId' => $party->id])->call('openSignature');
    useTemplate('Versão dois');
    resolve(GenerateContract::class)->handle($party, $this->actor);

    $panel->set('signedOn', CarbonImmutable::today()->format('Y-m-d'))->call('confirm')->assertDispatched('toast', variant: 'danger');

    expect($party->refresh()->status)->toBe(PartyStatus::Held);
});

test('a aba Contrato gera, avisa que ficou desatualizado e confirma', function (): void {
    $party = partyReadyForContract($this->actor);
    $panel = Livewire::actingAs($this->actor)->test(ContractPanel::class, ['partyId' => $party->id]);

    $panel->call('generate')->assertDispatched('toast', variant: 'success');
    $panel->assertSee($party->customer->name);
    $panel->assertDontSee('Contrato desatualizado');

    resolve(UpdateQuote::class)->handle($party, $this->actor, ['guests' => 101]);
    $panel->call('$refresh');
    $panel->assertSee('Contrato desatualizado');

    resolve(UpdateQuote::class)->handle($party, $this->actor, ['guests' => 100]);
    $panel->call('openSignature');
    $panel->call('confirm');
    $panel->assertHasNoErrors();
    $panel->assertSee('Assinado em');

    expect($party->refresh()->status)->toBe(PartyStatus::Confirmed);
});

test('a impressão mostra o texto escapado', function (): void {
    $party = partyReadyForContract($this->actor);
    useTemplate('<b>negrito</b> {{total}}');
    resolve(GenerateContract::class)->handle($party, $this->actor);

    $this->actingAs($this->actor)->get(route('parties.print-contract', $party->id))
        ->assertOk()
        ->assertSee('<b>negrito</b> R$ 3.000,00')
        ->assertDontSee('<b>negrito</b>', false);
});

test('a impressão sem contrato avisa em vez de quebrar', function (): void {
    $party = partyReadyForContract($this->actor);

    $this->actingAs($this->actor)->get(route('parties.print-contract', $party->id))->assertOk()->assertSee('ainda não foi gerado');
});

test('o gerente salva o modelo e os dados do negócio', function (): void {
    Livewire::actingAs(User::factory()->manager()->create())->test(ContractTemplate::class)
        ->assertSet('template', (string) file_get_contents(resource_path('contract-template.txt')))
        ->set('companyName', 'Salão Aurora')
        ->set('template', 'Total: {{total}}')
        ->call('save')
        ->assertHasNoErrors();

    expect(Setting::query()->find('company_name')?->value)->toBe('Salão Aurora')
        ->and(Setting::query()->find('contract_template')?->value)->toBe('Total: {{total}}');
});

test('modelo com marcador desconhecido não é salvo', function (): void {
    $screen = Livewire::actingAs(User::factory()->manager()->create())->test(ContractTemplate::class);

    $screen->set('template', 'Total: {{valor}}')->call('save');
    $screen->assertHasErrors('template');
    $screen->assertSee('{{valor}}');

    expect(Setting::query()->count())->toBe(0);
});

test('o modelo de exemplo só usa marcadores conhecidos', function (): void {
    expect(ContractRenderer::unknownPlaceholders((string) file_get_contents(resource_path('contract-template.txt'))))->toBe([]);
});

test('atendente não mexe no modelo', function (): void {
    Livewire::actingAs($this->actor)->test(ContractTemplate::class)->assertForbidden();
});
