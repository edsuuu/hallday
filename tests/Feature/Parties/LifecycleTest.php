<?php

declare(strict_types=1);

use App\Actions\Contracts\GenerateContract;
use App\Actions\Installments\GeneratePlan;
use App\Actions\Installments\UpdateInstallment;
use App\Actions\Parties\CancelParty;
use App\Actions\Parties\CompleteParty;
use App\Actions\Parties\ConfirmParty;
use App\Actions\Parties\CreateQuote;
use App\Actions\Parties\HoldParty;
use App\Actions\Parties\ReleaseHold;
use App\Actions\Parties\UpdateQuote;
use App\Domain\Exceptions\InvalidTransition;
use App\Domain\PartyStatus;
use App\Livewire\Parties\History;
use App\Models\Customer;
use App\Models\Party;
use App\Models\PartyLog;
use App\Models\Space;
use App\Models\User;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-03-01 10:00'));
    $this->actor = User::factory()->create(['name' => 'Bia Atendente']);
    $this->party = resolve(CreateQuote::class)->handle($this->actor, [
        'customer_id' => Customer::factory()->create()->id,
        'space_id' => Space::factory()->create()->id,
        'title' => 'Formatura',
        'starts_at' => CarbonImmutable::parse('2027-03-06 18:00'),
        'ends_at' => CarbonImmutable::parse('2027-03-06 23:00'),
        'guests' => 80,
        'items' => [['description' => 'Locação', 'unit_price_cents' => 250000]],
    ]);
});

test('da cotação à festa realizada, com quem fez cada passo e quando', function (): void {
    resolve(HoldParty::class)->handle($this->party, $this->actor, null);
    resolve(GeneratePlan::class)->handle($this->party, $this->actor, 0, 2, CarbonImmutable::today());
    resolve(GenerateContract::class)->handle($this->party, $this->actor);
    resolve(ConfirmParty::class)->handle($this->party, $this->actor, CarbonImmutable::today(), null);
    $this->travelTo(CarbonImmutable::parse('2027-03-06 19:00'));
    resolve(CompleteParty::class)->handle($this->party, $this->actor);

    expect($this->party->refresh()->status)->toBe(PartyStatus::Done)
        ->and(PartyLog::query()->orderBy('id')->pluck('action')->all())
        ->toBe(['quote_created', 'held', 'plan_generated', 'contract_generated', 'confirmed', 'completed'])
        ->and(PartyLog::query()->where('user_id', $this->actor->id)->count())->toBe(6);

    Livewire::test(History::class, ['partyId' => $this->party->id])
        ->assertSee(['Gerou o contrato', 'Registrou a assinatura', 'Assinado em 01/03/2027', 'Bia Atendente', '06/03/2027 19:00']);
});

test('confirmar sem contrato é recusado', function (): void {
    resolve(HoldParty::class)->handle($this->party, $this->actor, null);

    expect(fn () => resolve(ConfirmParty::class)->handle($this->party, $this->actor, CarbonImmutable::today(), null))
        ->toThrow(InvalidTransition::class, 'Gere o contrato')
        ->and($this->party->refresh()->status)->toBe(PartyStatus::Held);
});

test('confirmar um orçamento é recusado, mesmo com contrato de uma pré-reserva liberada', function (): void {
    resolve(HoldParty::class)->handle($this->party, $this->actor, null);
    resolve(GeneratePlan::class)->handle($this->party, $this->actor, 0, 1, CarbonImmutable::today());
    resolve(GenerateContract::class)->handle($this->party, $this->actor);
    resolve(ReleaseHold::class)->handle($this->party, $this->actor);

    expect(fn () => resolve(ConfirmParty::class)->handle($this->party, $this->actor, CarbonImmutable::today(), null))
        ->toThrow(InvalidTransition::class);
});

test('passos inválidos são recusados', function (): void {
    expect(fn () => resolve(CompleteParty::class)->handle($this->party, $this->actor))->toThrow(InvalidTransition::class);

    resolve(HoldParty::class)->handle($this->party, $this->actor, null);
    expect(fn () => resolve(HoldParty::class)->handle($this->party, $this->actor, null))->toThrow(InvalidTransition::class);

    resolve(CancelParty::class)->handle($this->party, $this->actor, 'Desistiu');
    expect(fn () => resolve(HoldParty::class)->handle($this->party, $this->actor, null))->toThrow(InvalidTransition::class);
});

test('confirmada trava itens, parcelas, contrato e o segundo clique', function (): void {
    resolve(HoldParty::class)->handle($this->party, $this->actor, null);
    resolve(GeneratePlan::class)->handle($this->party, $this->actor, 0, 1, CarbonImmutable::today());
    resolve(GenerateContract::class)->handle($this->party, $this->actor);
    resolve(ConfirmParty::class)->handle($this->party, $this->actor, CarbonImmutable::today(), null);
    $installment = Party::query()->findOrFail($this->party->id)->installments()->sole();

    expect(fn () => resolve(UpdateQuote::class)->handle($this->party, $this->actor, ['guests' => 81]))->toThrow(InvalidTransition::class)
        ->and(fn () => resolve(GeneratePlan::class)->handle($this->party, $this->actor, 0, 2, CarbonImmutable::today()))->toThrow(InvalidTransition::class)
        ->and(fn () => resolve(UpdateInstallment::class)->handle($installment, $this->actor, CarbonImmutable::today(), 1))->toThrow(InvalidTransition::class)
        ->and(fn () => resolve(GenerateContract::class)->handle($this->party, $this->actor))->toThrow(InvalidTransition::class)
        ->and(fn () => resolve(ConfirmParty::class)->handle($this->party, $this->actor, CarbonImmutable::today(), null))->toThrow(InvalidTransition::class)
        ->and(fn () => resolve(ReleaseHold::class)->handle($this->party, $this->actor))->toThrow(InvalidTransition::class);
});
