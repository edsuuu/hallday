<?php

declare(strict_types=1);

use App\Livewire\Settings\Spaces;
use App\Models\Space;
use App\Models\User;
use Livewire\Livewire;

test('gerente cria, edita e desativa espaço sem apagar', function (): void {
    $this->actingAs(User::factory()->manager()->create());

    $screen = Livewire::test(Spaces::class);

    $screen->assertSee('Nenhum espaço')
        ->set('name', 'Jardim')->set('capacity', '120')->set('price', '1.800,00')
        ->call('save')->assertHasNoErrors();
    $screen->assertSet('name', '');

    $space = Space::query()->sole();

    expect($space->only(['name', 'capacity', 'base_price_cents', 'active']))
        ->toBe(['name' => 'Jardim', 'capacity' => 120, 'base_price_cents' => 180000, 'active' => true]);

    $screen->call('edit', $space->id)->assertSet('price', '1.800,00')
        ->set('capacity', '150')->call('save')->assertHasNoErrors();
    // Repetido como viria de uma aba velha: não pode reativar.
    $screen->call('setActive', $space->id, false)->call('setActive', $space->id, false)->assertSee('Desativado');

    expect($space->fresh()?->active)->toBeFalse()
        ->and($space->fresh()?->capacity)->toBe(150)
        ->and(Space::query()->count())->toBe(1);

    $screen->call('setActive', $space->id, true);

    expect($space->fresh()?->active)->toBeTrue();
});

test('dados inválidos não gravam', function (string $field, string $value): void {
    $this->actingAs(User::factory()->manager()->create());

    Livewire::test(Spaces::class)
        ->set('name', 'Jardim')->set('capacity', '120')->set('price', '1.800,00')
        ->set($field, $value)
        ->call('save')->assertHasErrors($field);

    $this->assertDatabaseCount('spaces', 0);
})->with([['name', ''], ['capacity', '0'], ['capacity', 'muitos'], ['price', '-1'], ['price', '1,234.56']]);

test('atendente não usa o componente', function (): void {
    $this->actingAs(User::factory()->create());

    Livewire::test(Spaces::class)->assertForbidden();
});
