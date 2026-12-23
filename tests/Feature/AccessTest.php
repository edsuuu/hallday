<?php

declare(strict_types=1);

use App\Domain\UserRole;
use App\Models\Party;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

const TEAM_ROUTES = ['today', 'calendar', 'parties.index', 'parties.create', 'finance', 'tasks', 'customers', 'profile.edit', 'appearance.edit'];
const MANAGER_ROUTES = ['settings.spaces', 'settings.packages', 'settings.contract', 'settings.tasks', 'settings.users'];

test('visitante só vê o login', function (): void {
    $party = Party::factory()->create();

    foreach ([...TEAM_ROUTES, ...MANAGER_ROUTES] as $route) {
        $this->get(route($route))->assertRedirect(route('login'));
    }

    foreach (['parties.show', 'parties.print-quote', 'parties.print-contract'] as $route) {
        $this->get(route($route, $party))->assertRedirect(route('login'));
    }
});

test('atendente usa o sistema e recebe 403 nas configurações', function (): void {
    $this->actingAs(User::factory()->create());

    foreach (TEAM_ROUTES as $route) {
        $this->get(route($route))->assertOk()->assertDontSee(route('settings.users'));
    }

    foreach (MANAGER_ROUTES as $route) {
        $this->get(route($route))->assertForbidden();
    }

    $this->get(route('parties.show', Party::factory()->create()))->assertOk();
    $this->get(route('parties.show', 999))->assertNotFound();
});

test('gerente abre as configurações', function (): void {
    $this->actingAs(User::factory()->manager()->create());

    foreach (MANAGER_ROUTES as $route) {
        $this->get(route($route))->assertOk()->assertSee(route('settings.users'));
    }
});

test('só gerente configura, cancela confirmada e desfaz pagamento', function (string $ability): void {
    expect(Gate::forUser(User::factory()->manager()->create())->allows($ability))->toBeTrue()
        ->and(Gate::forUser(User::factory()->create())->allows($ability))->toBeFalse();
})->with(['manage-settings', 'cancel-confirmed', 'undo-payment']);

test('usuário nasce atendente e o papel não entra por atribuição em massa', function (): void {
    $user = User::factory()->create()->fresh();

    expect($user?->role)->toBe(UserRole::Attendant)
        ->and($user?->active)->toBeTrue()
        ->and($user?->isFillable('role'))->toBeFalse()
        ->and($user?->isFillable('active'))->toBeFalse();
});

test('não existe cadastro, senha esquecida nem verificação de e-mail', function (): void {
    foreach (['register', 'register.store', 'password.request', 'password.email', 'password.reset', 'password.update', 'verification.notice'] as $route) {
        expect(Route::has($route))->toBeFalse($route);
    }

    $this->get('/register')->assertNotFound();
    $this->get('/forgot-password')->assertNotFound();
});

test('a tela de perfil não apaga a conta', function (): void {
    $this->actingAs(User::factory()->manager()->create())
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertDontSee('delete-user')
        ->assertDontSee(__('Delete account'));

    expect(file_exists(app_path('Livewire/Settings/DeleteUserForm.php')))->toBeFalse();
});
