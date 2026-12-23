<?php

declare(strict_types=1);

use App\Livewire\Parties\Create;
use App\Livewire\Parties\Items;
use App\Livewire\Settings\Packages;
use App\Livewire\Settings\Spaces;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Party;
use App\Models\Space;
use App\Models\User;
use Livewire\Livewire;

test('mudar o preço do espaço ou do pacote não mexe em orçamento já criado', function (): void {
    $this->actingAs(User::factory()->manager()->create());
    $space = Space::factory()->create(['base_price_cents' => 250000]);
    $package = Package::factory()->create(['price_cents' => 8990, 'per_guest' => true]);

    Livewire::test(Create::class)
        ->set('customerId', (string) Customer::factory()->create()->id)
        ->set('spaceId', (string) $space->id)
        ->set('title', 'Formatura')
        ->set('startsOn', '2027-03-06')->set('startsAt', '18:00')
        ->set('endsOn', '2027-03-06')->set('endsAt', '23:00')
        ->set('guests', '120')
        ->call('save')
        ->assertHasNoErrors();

    $party = Party::query()->sole();

    Livewire::test(Items::class, ['partyId' => $party->id])
        ->set('packageId', (string) $package->id)
        ->call('addPackage')
        ->call('save')
        ->assertHasNoErrors();

    Livewire::test(Spaces::class)->call('edit', $space->id)->set('price', '9.000,00')->call('save')->assertHasNoErrors();
    Livewire::test(Packages::class)->call('edit', $package->id)->set('price', '200,00')->call('save')->assertHasNoErrors();

    expect($space->fresh()?->base_price_cents)->toBe(900000)
        ->and($package->fresh()?->price_cents)->toBe(20000)
        ->and($party->fresh()?->totalCents())->toBe(250000 + 120 * 8990);
});
