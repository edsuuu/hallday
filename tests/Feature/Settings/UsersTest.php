<?php

declare(strict_types=1);

use App\Domain\UserRole;
use App\Livewire\Settings\Users;
use App\Models\Party;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * Snapshot que o navegador guardaria do componente, para repetir a chamada de verdade.
 */
function snapshotOf(string $html, string $component): string
{
    preg_match_all('/wire:snapshot="([^"]+)"/', $html, $matches);

    foreach ($matches[1] as $encoded) {
        $snapshot = htmlspecialchars_decode($encoded, ENT_QUOTES);

        if (str_contains($snapshot, '"name":"'.$component.'"')) {
            return $snapshot;
        }
    }

    throw new LogicException('Componente não está na página: '.$component);
}

/**
 * Chamada ao endpoint do Livewire, passando pelo middleware como no navegador.
 *
 * @param  list<mixed>  $params
 * @return TestResponse<Response>
 */
function livewireCall(TestCase $test, string $snapshot, string $method, array $params): TestResponse
{
    Auth::forgetGuards();

    return $test->postJson(
        Livewire::getUpdateUri(),
        ['components' => [['snapshot' => $snapshot, 'updates' => [], 'calls' => [['method' => $method, 'params' => $params, 'path' => '']]]]],
        ['X-Livewire' => '1'],
    );
}

function login(TestCase $test, User $user, string $password = 'password'): void
{
    $test->post(route('login.store'), ['email' => $user->email, 'password' => $password]);
}

test('desativado não entra e continua visitante', function (): void {
    $user = User::factory()->create(['active' => false]);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('inativo com 2FA não chega ao desafio', function (): void {
    $user = User::factory()->withTwoFactor()->create(['active' => false]);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email')
        ->assertSessionMissing('login.id');

    $this->get(route('two-factor.login'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('com sessão aberta, a próxima página manda para o login', function (): void {
    $user = User::factory()->create();
    login($this, $user);
    Auth::forgetGuards();
    $this->get(route('today'))->assertOk();

    $user->forceFill(['active' => false])->save();
    Auth::forgetGuards();

    $this->get(route('today'))->assertRedirect(route('login', ['desativado' => 1]));
    $this->assertGuest();

    Auth::forgetGuards();
    $this->get(route('calendar'))->assertRedirect(route('login'));
});

test('com sessão aberta, a próxima chamada do Livewire manda para o login e não grava', function (): void {
    $user = User::factory()->create();
    [$first, $second] = Task::factory()->count(2)->for(Party::factory()->create())->create()->all();
    login($this, $user);
    Auth::forgetGuards();

    $snapshot = snapshotOf((string) $this->get(route('parties.show', ['party' => $first->party_id, 'aba' => 'tasks']))->getContent(), 'parties.tasks');
    livewireCall($this, $snapshot, 'complete', [$first->id])->assertOk();
    expect($first->fresh()?->done_at)->not->toBeNull();

    $user->forceFill(['active' => false])->save();

    livewireCall($this, $snapshot, 'complete', [$second->id])->assertRedirect(route('login', ['desativado' => 1]));
    expect($second->fresh()?->done_at)->toBeNull();
    $this->assertGuest();
});

test('o login explica por que a sessão caiu, sem depender de mensagem na sessão', function (): void {
    // O fetch do Livewire segue o redirect antes do navegador: mensagem em flash se perderia ali.
    $this->get(route('login', ['desativado' => 1]))->assertSee('Seu acesso foi desativado');
    $this->get(route('login', ['desativado' => 1]))->assertSee('Seu acesso foi desativado');
    $this->get(route('login'))->assertDontSee('Seu acesso foi desativado');
});

test('gerente cria usuário que entra com a senha definida', function (): void {
    $this->actingAs(User::factory()->manager()->create());

    $screen = Livewire::test(Users::class);

    $screen->set('name', 'Bia Atendente')->set('email', 'Bia@hallday.test')->set('role', 'attendant')
        ->set('password', 'segredo-da-bia')->set('password_confirmation', 'segredo-da-bia')
        ->call('save')->assertHasNoErrors();

    $screen->assertSet('password', '')->assertSee('Bia Atendente');

    $user = User::query()->where('email', 'bia@hallday.test')->sole();

    expect($user->role)->toBe(UserRole::Attendant)->and($user->active)->toBeTrue();

    Auth::logout();
    login($this, $user, 'segredo-da-bia');
    $this->assertAuthenticatedAs($user);
});

test('dados inválidos não criam usuário', function (string $field, string $value): void {
    $this->actingAs(User::factory()->manager()->create(['email' => 'chefe@hallday.test']));

    Livewire::test(Users::class)
        ->set('name', 'Bia')->set('email', 'bia@hallday.test')->set('role', 'attendant')
        ->set('password', 'segredo-da-bia')->set('password_confirmation', 'segredo-da-bia')
        ->set($field, $value)
        ->call('save')->assertHasErrors();

    $this->assertDatabaseCount('users', 1);
})->with([['name', ''], ['email', 'nada'], ['email', 'CHEFE@hallday.test'], ['role', 'admin'], ['password', 'curta'], ['password_confirmation', 'outra-senha']]);

test('gerente edita nome, e-mail e papel', function (): void {
    $this->actingAs(User::factory()->manager()->create());
    $user = User::factory()->create();

    Livewire::test(Users::class)
        ->call('edit', $user->id)->assertSet('email', $user->email)
        ->set('name', 'Caio')->set('role', 'manager')
        ->call('save')->assertHasNoErrors();

    expect($user->fresh()?->name)->toBe('Caio')
        ->and($user->fresh()?->role)->toBe(UserRole::Manager);
});

test('gerente define nova senha e o usuário entra com ela', function (): void {
    $this->actingAs(User::factory()->manager()->create());
    $user = User::factory()->create();

    $screen = Livewire::test(Users::class);

    $screen->call('openPassword', $user->id)
        ->set('newPassword', 'senha-nova-do-caio')->set('newPassword_confirmation', 'senha-nova-do-caio')
        ->call('setPassword')->assertHasNoErrors();
    $screen->assertSet('newPassword', '');

    Auth::logout();
    login($this, $user);
    $this->assertGuest();

    login($this, $user, 'senha-nova-do-caio');
    $this->assertAuthenticatedAs($user);
});

test('a própria senha não muda pela tela de usuários, que não pede a atual', function (): void {
    $manager = User::factory()->manager()->create();
    $this->actingAs($manager);

    Livewire::test(Users::class)
        ->call('openPassword', $manager->id)
        ->set('newPassword', 'senha-nova-qualquer')->set('newPassword_confirmation', 'senha-nova-qualquer')
        ->call('setPassword')->assertDispatched('toast', variant: 'danger');

    expect($manager->fresh()?->password)->toBe($manager->password);
});

test('gerente desativa e reativa outro usuário', function (): void {
    $this->actingAs(User::factory()->manager()->create());
    $user = User::factory()->manager()->create();

    $screen = Livewire::test(Users::class);

    $screen->call('setActive', $user->id, false)->assertDispatched('toast', variant: 'success', text: 'Acesso desativado.');
    $screen->assertSee('Desativado');
    expect($user->fresh()?->active)->toBeFalse();

    $screen->call('setActive', $user->id, true)->assertDispatched('toast', variant: 'success', text: 'Acesso reativado.');
    expect($user->fresh()?->active)->toBeTrue();
});

test('tela velha que manda desativar quem já foi desativado não reativa', function (): void {
    $this->actingAs(User::factory()->manager()->create());
    $user = User::factory()->create();
    $first = Livewire::test(Users::class);
    $stale = Livewire::test(Users::class);

    $first->call('setActive', $user->id, false);
    $stale->call('setActive', $user->id, false)->assertDispatched('toast', variant: 'success', text: 'Acesso desativado.');
    $stale->assertSee('Desativado');

    expect($user->fresh()?->active)->toBeFalse();
});

test('edição aberta antes de outro gerente mudar o usuário não desfaz a mudança', function (): void {
    $this->actingAs(User::factory()->manager()->create());
    $user = User::factory()->manager()->create(['name' => 'Caio']);
    $stale = Livewire::test(Users::class)->call('edit', $user->id);

    Livewire::test(Users::class)->call('edit', $user->id)->set('role', 'attendant')->call('save');
    $stale->set('name', 'Caio Souza')->call('save')->assertDispatched('toast', variant: 'danger');

    expect($user->fresh()?->role)->toBe(UserRole::Attendant)
        ->and($user->fresh()?->name)->toBe('Caio');

    $stale->call('edit', $user->id)->set('name', 'Caio Souza')->call('save')->assertDispatched('toast', variant: 'success');

    expect($user->fresh()?->name)->toBe('Caio Souza');
});

test('o último gerente ativo não é desativado nem rebaixado', function (): void {
    $manager = User::factory()->manager()->create();
    User::factory()->manager()->create(['active' => false]);
    $this->actingAs($manager);

    Livewire::test(Users::class)->call('setActive', $manager->id, false)->assertDispatched('toast', variant: 'danger');
    Livewire::test(Users::class)->call('edit', $manager->id)->set('role', 'attendant')->call('save')
        ->assertDispatched('toast', variant: 'danger');

    expect($manager->fresh()?->active)->toBeTrue()
        ->and($manager->fresh()?->role)->toBe(UserRole::Manager);
});

test('dois gerentes se desativando ao mesmo tempo não deixam o sistema sem gerente', function (string $change): void {
    $actor = User::factory()->manager()->create();
    $last = User::factory()->manager()->create();
    $this->actingAs($actor);
    $screen = Livewire::test(Users::class);

    // O outro gravou primeiro; o usuário desta tela ainda está em memória como gerente.
    User::query()->whereKey($actor->id)->update(['active' => false]);

    $change === 'deactivate'
        ? $screen->call('setActive', $last->id, false)
        : $screen->call('edit', $last->id)->set('role', 'attendant')->call('save');

    $screen->assertDispatched('toast', variant: 'danger');

    expect($last->fresh()?->active)->toBeTrue()
        ->and($last->fresh()?->role)->toBe(UserRole::Manager);
})->with(['deactivate', 'demote']);

test('ninguém desativa nem rebaixa a si mesmo, mesmo com outro gerente', function (): void {
    $manager = User::factory()->manager()->create();
    User::factory()->manager()->create();
    $this->actingAs($manager);

    Livewire::test(Users::class)->call('setActive', $manager->id, false)->assertDispatched('toast', variant: 'danger');
    Livewire::test(Users::class)->call('edit', $manager->id)->set('role', 'attendant')->call('save')
        ->assertDispatched('toast', variant: 'danger');
    Livewire::test(Users::class)->call('edit', $manager->id)->set('name', 'Outro nome')->call('save')
        ->assertDispatched('toast', variant: 'success');

    expect($manager->fresh()?->active)->toBeTrue()
        ->and($manager->fresh()?->role)->toBe(UserRole::Manager)
        ->and($manager->fresh()?->name)->toBe('Outro nome');
});

test('não existe ação de apagar usuário', function (): void {
    $manager = User::factory()->manager()->create();
    User::factory()->create();

    $methods = array_map(mb_strtolower(...), get_class_methods(Users::class));

    expect(preg_grep('/delete|destroy|remove|apagar|excluir/', $methods))->toBeEmpty();

    Livewire::actingAs($manager)->test(Users::class)
        ->assertDontSee('Apagar')
        ->assertDontSee('Excluir');
});

test('atendente não usa o componente de usuários', function (): void {
    $this->actingAs(User::factory()->create());

    Livewire::test(Users::class)->assertForbidden();
});
