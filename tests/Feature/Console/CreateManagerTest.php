<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

test('cria o gerente, que entra mesmo com e-mail digitado em maiúsculas', function (): void {
    $password = Str::password(16);

    $this->command('app:create-manager')
        ->expectsQuestion('E-mail', 'Dona@hallday.test')
        ->expectsQuestion('Nome', 'Dona do Salão')
        ->expectsQuestion('Senha', $password)
        ->expectsQuestion('Repita a senha', $password)
        ->assertExitCode(0);

    expect(User::query()->sole()->isManager())->toBeTrue();

    $this->post(route('login.store'), ['email' => 'Dona@hallday.test', 'password' => $password])->assertRedirect(route('today'));
    $this->assertAuthenticated();
});

test('e-mail que já existe volta como gerente ativo, com senha nova e sem 2FA', function (): void {
    $user = User::factory()->withTwoFactor()->create(['active' => false]);
    $password = Str::password(16);

    $this->command('app:create-manager')
        ->expectsQuestion('E-mail', $user->email)
        ->expectsConfirmation($user->email.' já existe. Definir nova senha, reativar como gerente e desligar o 2FA?', 'yes')
        ->expectsQuestion('Senha', $password)
        ->expectsQuestion('Repita a senha', $password)
        ->assertExitCode(0);

    $user->refresh();

    expect($user->isManager())->toBeTrue()
        ->and($user->active)->toBeTrue()
        ->and($user->hasEnabledTwoFactorAuthentication())->toBeFalse()
        ->and(Hash::check($password, $user->password))->toBeTrue();
});

test('sem confirmação ou com senha diferente nada muda', function (): void {
    $user = User::factory()->create();
    $before = $user->fresh()?->getAttributes();

    $this->command('app:create-manager')
        ->expectsQuestion('E-mail', $user->email)
        ->expectsConfirmation($user->email.' já existe. Definir nova senha, reativar como gerente e desligar o 2FA?', 'no')
        ->assertExitCode(0);

    $this->command('app:create-manager')
        ->expectsQuestion('E-mail', 'outra@hallday.test')
        ->expectsQuestion('Nome', 'Outra')
        ->expectsQuestion('Senha', Str::password(16))
        ->expectsQuestion('Repita a senha', Str::password(16))
        ->assertExitCode(1);

    expect($user->fresh()?->getAttributes())->toBe($before)->and(User::query()->count())->toBe(1);
});
