<?php

declare(strict_types=1);

use App\Livewire\Parties\Items;
use App\Livewire\Settings\Packages;
use App\Models\Package;
use App\Models\Party;
use App\Models\User;
use Livewire\Livewire;

test('gerente cria, edita e desativa pacote, que sai dos orçamentos novos', function (): void {
    $this->actingAs(User::factory()->manager()->create());

    $screen = Livewire::test(Packages::class);

    $screen->assertSee('Nenhum pacote')
        ->set('name', 'Buffet')->set('price', '89,90')->set('perGuest', true)->set('description', 'Jantar')
        ->call('save')->assertHasNoErrors();
    $screen->assertSet('name', '');

    $package = Package::query()->sole();

    expect($package->only(['name', 'price_cents', 'per_guest', 'active']))
        ->toBe(['name' => 'Buffet', 'price_cents' => 8990, 'per_guest' => true, 'active' => true]);

    $screen->call('edit', $package->id)->assertSet('price', '89,90')
        ->set('price', '99,90')->call('save')->assertHasNoErrors();
    // Repetido como viria de uma aba velha: não pode reativar.
    $screen->call('setActive', $package->id, false)->call('setActive', $package->id, false)->assertSee('Desativado');

    expect($package->fresh()?->price_cents)->toBe(9990)
        ->and(Package::query()->count())->toBe(1);

    $party = Party::factory()->create();

    Livewire::test(Items::class, ['partyId' => $party->id])
        ->assertDontSee('Buffet')
        ->set('packageId', (string) $package->id)
        ->call('addPackage')
        ->assertStatus(404);
});

test('preço inválido não grava e atendente não usa o componente', function (): void {
    $this->actingAs(User::factory()->manager()->create());

    Livewire::test(Packages::class)->set('name', 'Buffet')->set('price', 'abc')->call('save')->assertHasErrors('price');

    $this->assertDatabaseCount('packages', 0);

    $this->actingAs(User::factory()->create());

    Livewire::test(Packages::class)->assertForbidden();
});
