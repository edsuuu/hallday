<?php

declare(strict_types=1);

use App\Livewire\Settings\Profile;
use App\Models\User;
use Livewire\Livewire;

test('profile page is displayed', function (): void {
    $this->actingAs($user = User::factory()->create());

    $this->get(route('profile.edit'))->assertOk();
});

test('profile information can be updated', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test(Profile::class)
        ->set('name', 'Test User')
        ->set('email', 'test@example.com')
        ->call('updateProfileInformation');

    $response->assertHasNoErrors();

    $user->refresh();

    expect($user->name)->toEqual('Test User');
    expect($user->email)->toEqual('test@example.com');
});

test('e-mail é guardado em minúsculas e não repete o de outra pessoa', function (): void {
    User::factory()->create(['email' => 'ana@hallday.test']);
    $this->actingAs($user = User::factory()->create());

    Livewire::test(Profile::class)->set('email', 'ANA@hallday.test')->call('updateProfileInformation')->assertHasErrors('email');
    Livewire::test(Profile::class)->set('email', 'Bia@hallday.test')->call('updateProfileInformation')->assertHasNoErrors();

    expect($user->fresh()?->email)->toBe('bia@hallday.test');
});
