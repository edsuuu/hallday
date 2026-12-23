<?php

declare(strict_types=1);

use App\Actions\Installments\GeneratePlan;
use App\Actions\Installments\PayInstallment;
use App\Actions\Installments\UndoPayment;
use App\Actions\Installments\UpdateInstallment;
use App\Actions\Parties\CancelParty;
use App\Domain\Exceptions\InvalidTransition;
use App\Domain\Exceptions\PlanMismatch;
use App\Domain\PartyStatus;
use App\Livewire\Parties\History;
use App\Livewire\Parties\Installments;
use App\Models\Installment;
use App\Models\Party;
use App\Models\PartyItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function generatePlan(Party $party, User $user, int $downPayment, int $installments, string $firstDueDate = '2027-01-31'): void
{
    resolve(GeneratePlan::class)->handle($party, $user, $downPayment, $installments, CarbonImmutable::parse($firstDueDate));
}

function payInstallment(Installment $installment, User $user, string $method = 'pix', string $paidAt = '2026-12-20'): Installment
{
    return resolve(PayInstallment::class)->handle($installment, $user, CarbonImmutable::parse($paidAt), $method);
}

function undoPayment(Installment $installment, User $user): Installment
{
    return resolve(UndoPayment::class)->handle($installment, $user);
}

function editInstallment(Installment $installment, User $user, string $dueDate, int $amount): Installment
{
    return resolve(UpdateInstallment::class)->handle($installment, $user, CarbonImmutable::parse($dueDate), $amount);
}

function installmentNumber(Party $party, int $number): Installment
{
    return $party->installments()->where('number', $number)->firstOrFail();
}

/**
 * @return list<array<string, mixed>>
 */
function storedPlan(Party $party): array
{
    return array_values($party->installments()->reorder('number')->get()->map->getAttributes()->all());
}

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-22 10:00'));
    $this->manager = User::factory()->manager()->create();
    $this->attendant = User::factory()->create();
    $this->party = Party::factory()->create();
    $this->item = PartyItem::factory()->for($this->party)->create(['unit_price_cents' => 1000000]);
});

test('gera sinal e parcelas somando o total e registra no histórico', function (): void {
    generatePlan($this->party, $this->attendant, 100000, 7);

    expect($this->party->installments()->pluck('amount_cents')->all())->toBe([100000, 128572, 128572, 128572, 128571, 128571, 128571, 128571])
        ->and($this->party->installments()->pluck('number')->all())->toBe([1, 2, 3, 4, 5, 6, 7, 8])
        ->and(installmentNumber($this->party, 2)->due_date->format('Y-m-d'))->toBe('2027-02-28')
        ->and($this->party->logs()->sole()->action)->toBe('plan_generated');
});

test('gerar de novo com o sinal pago mantém o pagamento e a soma fecha', function (): void {
    generatePlan($this->party, $this->attendant, 100000, 7);
    payInstallment(installmentNumber($this->party, 1), $this->attendant, 'cash', '2026-12-18');
    $paid = installmentNumber($this->party, 1)->getAttributes();
    $this->item->update(['unit_price_cents' => 1200000]);

    $this->travel(1)->days();
    generatePlan($this->party, $this->manager, 0, 3, '2027-03-10');

    expect(installmentNumber($this->party, 1)->getAttributes())->toBe($paid)
        ->and($paid)->toMatchArray(['amount_cents' => 100000, 'payment_method' => 'cash', 'paid_by' => $this->attendant->id, 'number' => 1])
        ->and($this->party->installments()->reorder('number')->pluck('number')->all())->toBe([1, 2, 3, 4])
        ->and((int) $this->party->installments()->sum('amount_cents'))->toBe(1200000)
        ->and($this->party->installments()->whereNull('paid_at')->pluck('amount_cents')->all())->toBe([366667, 366667, 366666]);
});

test('pago maior que o total é recusado sem apagar nada', function (): void {
    generatePlan($this->party, $this->attendant, 500000, 5);
    payInstallment(installmentNumber($this->party, 1), $this->attendant);
    $this->item->update(['unit_price_cents' => 499999]);
    $before = storedPlan($this->party);

    expect(fn () => generatePlan($this->party, $this->attendant, 0, 2))->toThrow(PlanMismatch::class, 'Já foi pago R$ 5.000,00')
        ->and(storedPlan($this->party))->toBe($before);
});

test('tudo pago: gerar de novo só tira as parcelas em aberto', function (): void {
    generatePlan($this->party, $this->attendant, 500000, 5);
    payInstallment(installmentNumber($this->party, 1), $this->attendant);
    $this->item->update(['unit_price_cents' => 500000]);

    generatePlan($this->party, $this->attendant, 0, 0);

    expect($this->party->installments()->pluck('number')->all())->toBe([1]);
});

test('sinal ou número de parcelas fora do limite é recusado sem gravar', function (int $downPayment, int $installments): void {
    expect(fn () => generatePlan($this->party, $this->attendant, $downPayment, $installments))->toThrow(ValidationException::class)
        ->and($this->party->installments()->count())->toBe(0);
})->with([
    'sinal negativo' => [-1, 3],
    'parcelas demais' => [0, 61],
]);

test('plano em festa que não é orçamento nem pré-reserva é recusado', function (PartyStatus $status): void {
    generatePlan($this->party, $this->attendant, 0, 4);
    $before = storedPlan($this->party);
    $stale = $this->party->fresh() ?? $this->party;
    $this->party->update(['status' => $status]);

    expect(fn () => generatePlan($stale, $this->manager, 0, 2))->toThrow(InvalidTransition::class)
        ->and(storedPlan($this->party))->toBe($before);
})->with([PartyStatus::Confirmed, PartyStatus::Done, PartyStatus::Cancelled]);

test('pagar registra data, forma e usuário, e só uma vez', function (): void {
    generatePlan($this->party, $this->attendant, 0, 4);
    $stale = installmentNumber($this->party, 1);

    payInstallment($stale, $this->attendant, 'pix', '2026-12-20');

    $paid = installmentNumber($this->party, 1);

    expect($paid->paid_at?->format('Y-m-d'))->toBe('2026-12-20')
        ->and($paid->payment_method)->toBe('pix')
        ->and($paid->paid_by)->toBe($this->attendant->id)
        ->and(fn (): Installment => payInstallment($stale, $this->manager, 'cash'))->toThrow(InvalidTransition::class, 'paga ou cancelada')
        ->and(installmentNumber($this->party, 1)->getAttributes())->toBe($paid->getAttributes())
        ->and($this->party->logs()->where('action', 'installment_paid')->count())->toBe(1);
});

test('forma desconhecida e data futura são recusadas', function (string $method, string $paidAt): void {
    generatePlan($this->party, $this->attendant, 0, 4);

    expect(fn (): Installment => payInstallment(installmentNumber($this->party, 1), $this->attendant, $method, $paidAt))
        ->toThrow(ValidationException::class)
        ->and(installmentNumber($this->party, 1)->paid_at)->toBeNull();
})->with([
    ['fiado', '2026-12-20'],
    ['pix', '2026-12-23'],
]);

test('parcela cancelada por outra aba não é paga', function (): void {
    generatePlan($this->party, $this->attendant, 0, 4);
    $stale = installmentNumber($this->party, 1);
    resolve(CancelParty::class)->handle($this->party, $this->attendant, 'Cliente desistiu');

    expect(fn (): Installment => payInstallment($stale, $this->attendant))->toThrow(InvalidTransition::class)
        ->and(installmentNumber($this->party, 1)->paid_at)->toBeNull()
        ->and(installmentNumber($this->party, 1)->cancelled_at)->not->toBeNull();
});

test('parcela apagada por um plano novo não é paga nem editada', function (): void {
    generatePlan($this->party, $this->attendant, 0, 4);
    $stale = installmentNumber($this->party, 1);
    generatePlan($this->party, $this->attendant, 0, 2);

    expect(fn (): Installment => payInstallment($stale, $this->attendant))->toThrow(InvalidTransition::class)
        ->and(fn (): Installment => editInstallment($stale, $this->attendant, '2027-02-01', 100))->toThrow(InvalidTransition::class)
        ->and($this->party->installments()->whereNotNull('paid_at')->count())->toBe(0);
});

test('só o gerente desfaz um pagamento', function (): void {
    generatePlan($this->party, $this->attendant, 0, 4);
    $installment = payInstallment(installmentNumber($this->party, 1), $this->attendant);

    expect(fn (): Installment => undoPayment($installment, $this->attendant))->toThrow(AuthorizationException::class)
        ->and(installmentNumber($this->party, 1)->paid_at)->not->toBeNull();

    undoPayment($installment, $this->manager);

    $open = installmentNumber($this->party, 1);

    expect($open->only(['paid_at', 'payment_method', 'paid_by', 'cancelled_at']))->toBe(['paid_at' => null, 'payment_method' => null, 'paid_by' => null, 'cancelled_at' => null])
        ->and(fn (): Installment => undoPayment($installment, $this->manager))->toThrow(InvalidTransition::class, 'não está paga')
        ->and($this->party->logs()->where('action', 'payment_undone')->count())->toBe(1);
});

test('desfazer pagamento em festa cancelada deixa a parcela cancelada e fora das atrasadas', function (): void {
    generatePlan($this->party, $this->attendant, 0, 4, '2026-11-10');
    $installment = payInstallment(installmentNumber($this->party, 1), $this->attendant);
    resolve(CancelParty::class)->handle($this->party, $this->attendant, 'Cliente desistiu');

    undoPayment($installment, $this->manager);

    $undone = installmentNumber($this->party, 1);

    expect($undone->paid_at)->toBeNull()
        ->and($undone->cancelled_at)->not->toBeNull()
        ->and($undone->isOverdue())->toBeFalse()
        ->and(Installment::query()->open()->count())->toBe(0);
});

test('edita vencimento e valor de parcela em aberto', function (): void {
    generatePlan($this->party, $this->attendant, 0, 4);

    editInstallment(installmentNumber($this->party, 2), $this->attendant, '2027-05-05', 100);

    expect(installmentNumber($this->party, 2)->amount_cents)->toBe(100)
        ->and(installmentNumber($this->party, 2)->due_date->format('Y-m-d'))->toBe('2027-05-05')
        ->and($this->party->logs()->where('action', 'installment_updated')->count())->toBe(1);
});

test('não edita parcela paga, nem deixa valor zero', function (): void {
    generatePlan($this->party, $this->attendant, 0, 4);
    $paid = payInstallment(installmentNumber($this->party, 1), $this->attendant);
    $before = storedPlan($this->party);

    expect(fn (): Installment => editInstallment($paid, $this->manager, '2027-05-05', 100))->toThrow(InvalidTransition::class)
        ->and(fn (): Installment => editInstallment(installmentNumber($this->party, 2), $this->manager, '2027-05-05', 0))->toThrow(ValidationException::class)
        ->and(storedPlan($this->party))->toBe($before);
});

test('editar parcela com a festa confirmada em outra aba é recusado', function (): void {
    generatePlan($this->party, $this->attendant, 0, 4);
    $stale = installmentNumber($this->party, 1)->load('party');
    $this->party->update(['status' => PartyStatus::Confirmed]);
    $before = storedPlan($this->party);

    expect(fn (): Installment => editInstallment($stale, $this->attendant, '2027-05-05', 100))->toThrow(InvalidTransition::class)
        ->and(storedPlan($this->party))->toBe($before);
});

test('a tela gera o plano, avisa quando a soma deixa de fechar e paga uma parcela', function (): void {
    $this->actingAs($this->attendant);

    $screen = Livewire::test(Installments::class, ['partyId' => $this->party->id]);

    $screen->assertSee('Nenhuma parcela')
        ->set('downPayment', '1.000,00')
        ->set('count', '7')
        ->set('firstDueDate', '2027-01-31')
        ->call('generate')
        ->assertHasNoErrors();
    $screen->assertSee('R$ 1.285,72')
        ->assertSee('28/02/2027')
        ->assertDontSee('e o total é');
    $screen->assertDispatched('party-updated');

    $this->item->update(['unit_price_cents' => 1100000]);
    $first = installmentNumber($this->party, 1);

    $screen->call('openPayment', $first->id)
        ->assertSet('paidOn', '2026-12-22')
        ->set('method', 'transfer')
        ->call('pay')
        ->assertHasNoErrors();
    $screen->assertSee('As parcelas somam R$ 10.000,00 e o total é R$ 11.000,00')
        ->assertSee('Paga em 22/12/2026, Transferência');

    expect(installmentNumber($this->party, 1)->paid_by)->toBe($this->attendant->id);
    Livewire::test(History::class, ['partyId' => $this->party->id])
        ->assertSee('Registrou um pagamento')
        ->assertSee('Parcela 1, R$ 1.000,00');
});

test('a tela mostra no diálogo o plano que não fecha e o valor mal digitado', function (): void {
    $this->actingAs($this->attendant);

    $screen = Livewire::test(Installments::class, ['partyId' => $this->party->id]);

    $screen->set('downPayment', '99.999,00')->set('count', '3')->call('generate')->assertHasErrors('plan');
    $screen->set('downPayment', '1,234.56')->call('generate')->assertHasErrors('downPayment');
    $screen->set('downPayment', '')->set('count', '61')->call('generate')->assertHasErrors('count');

    expect($this->party->installments()->count())->toBe(0);
});

test('a tela edita uma parcela e desiste quando a festa foi confirmada em outra aba', function (): void {
    $this->actingAs($this->attendant);
    generatePlan($this->party, $this->attendant, 0, 4);
    $second = installmentNumber($this->party, 2);

    $screen = Livewire::test(Installments::class, ['partyId' => $this->party->id]);

    $screen->call('openEdit', $second->id)
        ->assertSet('amount', '2.500,00')
        ->assertSet('dueDate', '2027-02-28')
        ->set('amount', '2.000,00')
        ->call('saveEdit')
        ->assertHasNoErrors();
    $screen->call('openEdit', $second->id)->set('amount', '0')->call('saveEdit')->assertHasErrors('amount');

    $this->party->update(['status' => PartyStatus::Confirmed]);

    $screen->set('amount', '9,00')->call('saveEdit')->assertDispatched('toast', variant: 'danger');
    $screen->assertDontSee('Gerar plano');

    expect(installmentNumber($this->party, 2)->amount_cents)->toBe(200000);
});

test('a tela não age sobre parcela de outra festa', function (): void {
    $this->actingAs($this->manager);
    $other = Installment::factory()->create();

    Livewire::test(Installments::class, ['partyId' => $this->party->id])
        ->call('openPayment', $other->id)
        ->set('method', 'pix')
        ->call('pay')
        ->assertDispatched('toast', variant: 'danger');

    expect($other->fresh()?->paid_at)->toBeNull();
});

test('a tela só oferece desfazer ao gerente e recusa o atendente que forçar', function (): void {
    generatePlan($this->party, $this->attendant, 0, 4);
    $paid = payInstallment(installmentNumber($this->party, 1), $this->attendant);

    $this->actingAs($this->attendant);
    Livewire::test(Installments::class, ['partyId' => $this->party->id])
        ->assertDontSee('Desfazer')
        ->call('openUndo', $paid->id)
        ->call('undo')
        ->assertForbidden();

    expect($paid->fresh()?->paid_at)->not->toBeNull();

    $this->actingAs($this->manager);
    Livewire::test(Installments::class, ['partyId' => $this->party->id])
        ->assertSee('Desfazer')
        ->call('openUndo', $paid->id)
        ->call('undo')
        ->assertDispatched('toast', variant: 'success');

    expect($paid->fresh()?->paid_at)->toBeNull();
});

test('depois de pagar, desfazer e refazer o plano, a conferência do banco passa', function (): void {
    generatePlan($this->party, $this->attendant, 100000, 7);
    payInstallment(installmentNumber($this->party, 1), $this->attendant);
    generatePlan($this->party, $this->attendant, 0, 2);
    undoPayment(installmentNumber($this->party, 1), $this->manager);
    generatePlan($this->party, $this->attendant, 0, 3);
    $this->party->update(['status' => PartyStatus::Cancelled]);

    $this->command('app:check-integrity')->assertSuccessful();
});
