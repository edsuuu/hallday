<?php

declare(strict_types=1);

use App\Actions\Parties\HoldParty;
use App\Domain\PartyStatus;
use App\Livewire\Customers\Index as Customers;
use App\Livewire\Parties\Create;
use App\Livewire\Parties\Index;
use App\Models\Customer;
use App\Models\Party;
use App\Models\PartyItem;
use App\Models\Setting;
use App\Models\Space;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->actingAs(User::factory()->create());
});

test('cadastra o cliente junto com o orçamento', function (): void {
    Livewire::test(Create::class)
        ->set('newCustomer', true)
        ->set('customerName', 'Joana Exemplo')
        ->set('customerPhone', '(11) 90000-0009')
        ->set('spaceId', (string) Space::factory()->create()->id)
        ->set('title', 'Bodas')
        ->set('startsOn', '2027-03-06')->set('startsAt', '18:00')
        ->set('endsOn', '2027-03-06')->set('endsAt', '23:00')
        ->set('guests', '80')
        ->call('save')
        ->assertHasNoErrors();

    expect(Party::query()->sole()->customer->name)->toBe('Joana Exemplo');
});

test('cliente novo não fica gravado quando o orçamento é recusado', function (): void {
    Livewire::test(Create::class)
        ->set('newCustomer', true)
        ->set('customerName', 'Joana Exemplo')
        ->set('spaceId', (string) Space::factory()->create()->id)
        ->set('title', 'Bodas')
        ->set('startsOn', '2027-03-06')->set('startsAt', '18:15')
        ->set('endsOn', '2027-03-06')->set('endsAt', '23:00')
        ->set('guests', '80')
        ->call('save')
        ->assertHasErrors('startsAt');

    $this->assertDatabaseCount('customers', 0);
});

test('a busca de cliente filtra a lista', function (): void {
    Customer::factory()->create(['name' => 'Marina Exemplo']);
    Customer::factory()->create(['name' => 'Rafael Exemplo']);

    Livewire::test(Create::class)->set('customerSearch', 'mari')->assertSee('Marina Exemplo')->assertDontSee('Rafael Exemplo');
});

test('avisa se o horário está livre, ocupado ou inválido', function (): void {
    $space = Space::factory()->create();
    $held = Party::factory()->for($space)->create(['title' => 'Bodas de prata']);
    resolve(HoldParty::class)->handle($held, User::factory()->create(), null);

    Livewire::test(Create::class)
        ->set('spaceId', (string) $space->id)
        ->set('startsOn', '2027-03-06')->set('startsAt', '20:00')
        ->set('endsOn', '2027-03-06')->set('endsAt', '22:00')
        ->assertSee('Ocupado por "Bodas de prata"')
        ->set('startsOn', '2027-03-08')->set('endsOn', '2027-03-08')
        ->assertSee('Livre neste horário')
        ->set('startsAt', '20:15')
        ->assertSee('Horário inválido');
});

test('a lista busca por título ou cliente e filtra por situação', function (): void {
    Party::factory()->create(['title' => 'Casamento', 'customer_id' => Customer::factory()->create(['name' => 'Marina'])->id]);
    Party::factory()->create(['title' => 'Formatura', 'status' => PartyStatus::Cancelled, 'customer_id' => Customer::factory()->create(['name' => 'Rafael'])->id]);

    Livewire::test(Index::class)
        ->assertSee('Casamento')->assertSee('Formatura')
        ->set('search', 'marina')->assertSee('Casamento')->assertDontSee('Formatura')
        ->set('search', 'forma')->assertSee('Formatura')->assertDontSee('Casamento')
        ->set('search', '')->set('status', 'quote')->assertSee('Casamento')->assertDontSee('Formatura')
        ->set('status', 'done')->assertSee('Nenhuma festa encontrada');
});

test('cadastro de clientes cria, edita e busca, sem apagar', function (): void {
    $screen = Livewire::test(Customers::class);

    $screen->assertSee('Nenhum cliente')
        ->set('name', 'Marina Exemplo')->set('email', 'errado')->call('save')->assertHasErrors('email');
    $screen->set('email', 'marina@example.com')->call('save')->assertHasNoErrors();
    $screen->assertSet('name', '');

    $customer = Customer::query()->sole();

    $screen->call('edit', $customer->id)->assertSet('name', 'Marina Exemplo')
        ->set('phone', '(11) 90000-0001')->call('save')->assertHasNoErrors();
    $screen->set('search', 'zzz')->assertSee('Nenhum cliente');

    expect($customer->fresh()?->phone)->toBe('(11) 90000-0001')
        ->and(Customer::query()->count())->toBe(1);
});

test('a impressão do orçamento mostra itens, total e validade, sem menus', function (): void {
    $party = Party::factory()->create(['title' => 'Casamento', 'discount_cents' => 1000, 'quote_valid_until' => '2027-02-10']);
    PartyItem::factory()->for($party)->create(['description' => 'Locação do salão']);

    $this->get(route('parties.print-quote', $party))
        ->assertOk()
        ->assertSee('Locação do salão')
        ->assertSee('R$ 2.490,00')
        ->assertSee('R$ 10,00')
        ->assertSee('10/02/2027')
        ->assertDontSee('Menu principal')
        ->assertDontSee('aria-label="Principal"', false);

    Setting::query()->create(['key' => 'company_name', 'value' => 'Salão do Teste']);
    $this->get(route('parties.print-quote', $party))->assertSee('Salão do Teste');

    $this->get(route('parties.print-quote', 999))->assertNotFound();
});
