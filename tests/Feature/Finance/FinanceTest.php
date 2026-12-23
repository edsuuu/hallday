<?php

declare(strict_types=1);

use App\Livewire\Finance\Index;
use App\Models\Installment;
use App\Models\Party;
use App\Models\User;
use Carbon\CarbonImmutable;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/**
 * @param  array<string, mixed>  $attributes
 */
function installment(Party $party, int $number, string $dueDate, int $amount, array $attributes = []): Installment
{
    return Installment::factory()->for($party)->create(['number' => $number, 'due_date' => $dueDate, 'amount_cents' => $amount, ...$attributes]);
}

/**
 * @param  Testable<Component>  $screen
 * @return list<int>
 */
function listedNumbers(Testable $screen): array
{
    /** @var list<array{number: int}> $rows */
    $rows = $screen->viewData('rows');

    return array_column($rows, 'number');
}

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-22 10:00'));
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->party = Party::factory()->create(['title' => 'Casamento de Ana']);
});

test('atrasada é a vencida antes de hoje, sem pagamento e sem cancelamento', function (): void {
    installment($this->party, 1, '2026-12-21', 10100);
    installment($this->party, 2, '2026-11-01', 20200);
    installment($this->party, 3, '2026-12-22', 30300);
    installment($this->party, 4, '2027-01-10', 40400);
    installment($this->party, 5, '2026-12-01', 50500, ['paid_at' => '2026-12-02', 'payment_method' => 'pix', 'paid_by' => $this->user->id]);
    installment($this->party, 6, '2026-12-01', 60600, ['cancelled_at' => '2026-12-02']);

    $screen = Livewire::test(Index::class);

    expect(listedNumbers($screen))->toBe([2, 1]);
    $screen->assertSee('R$ 303,00')->assertSee('Casamento de Ana')->assertSee('51 dias de atraso')->assertSee('1 dia de atraso');

    $screen->call('show', 'a-receber');

    expect(listedNumbers($screen))->toBe([3, 4]);
    $screen->assertSee('R$ 707,00');
});

test('recebidas são as pagas dentro do mês corrente', function (): void {
    $paid = ['payment_method' => 'cash', 'paid_by' => $this->user->id];
    installment($this->party, 1, '2026-11-10', 100, ['paid_at' => '2026-11-30 23:59:59', ...$paid]);
    installment($this->party, 2, '2026-11-10', 200, ['paid_at' => '2026-12-01 00:00:00', ...$paid]);
    installment($this->party, 3, '2027-02-10', 300, ['paid_at' => '2026-12-22 00:00:00', ...$paid]);

    $screen = Livewire::test(Index::class)->call('show', 'recebidas');

    expect(listedNumbers($screen))->toBe([3, 2]);
    $screen->assertSee('R$ 5,00')->assertSee('Paga em 22/12/2026, Dinheiro');
});

test('cada linha leva para as parcelas da festa', function (): void {
    installment($this->party, 1, '2026-12-01', 100);

    Livewire::test(Index::class)->assertSeeHtml(route('parties.show', ['party' => $this->party->id, 'aba' => 'installments']));
});

test('lista vazia diz o que não há', function (string $filter, string $message): void {
    Livewire::test(Index::class)->call('show', $filter)->assertSee($message);
})->with([
    ['atrasadas', 'Nenhuma parcela atrasada'],
    ['a-receber', 'Nada a receber'],
    ['recebidas', 'Nenhum pagamento registrado neste mês'],
]);

test('muitas parcelas saem em páginas, e o total soma todas', function (): void {
    foreach (range(1, 25) as $number) {
        installment($this->party, $number, '2026-12-01', 1000);
    }

    $screen = Livewire::test(Index::class);

    expect(listedNumbers($screen))->toHaveCount(20);
    $screen->assertSee('R$ 250,00')->call('nextPage');
    expect(listedNumbers($screen))->toHaveCount(5);
    $screen->call('show', 'atrasadas');
    expect(listedNumbers($screen))->toHaveCount(20);
});

test('filtro desconhecido no endereço cai nas atrasadas', function (): void {
    installment($this->party, 1, '2026-12-01', 100);

    $screen = Livewire::withQueryParams(['ver' => 'tudo'])->test(Index::class);

    expect(listedNumbers($screen))->toBe([1]);
});

test('a rota do financeiro abre para o atendente', function (): void {
    $this->get('/financeiro')->assertOk()->assertSee('A receber');
});
