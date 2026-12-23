<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Concerns\RunsActions;
use App\Domain\UserRole;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Usuário nunca é apagado, só desativado: quem recebeu parcela ou fez um passo
 * continua no histórico.
 */
final class Users extends Component
{
    use PasswordValidationRules;
    use ProfileValidationRules;
    use RunsActions;

    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public ?string $editingMark = null;

    /** Usuário do diálogo de senha. */
    #[Locked]
    public ?int $passwordUserId = null;

    public string $name = '';

    public string $email = '';

    public string $role = 'attendant';

    public string $password = '';

    public string $password_confirmation = '';

    public string $newPassword = '';

    public string $newPassword_confirmation = '';

    public function boot(): void
    {
        Gate::authorize('manage-settings');
    }

    public function edit(int $userId): void
    {
        $user = User::query()->findOrFail($userId);

        $this->cancel();
        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->role = $user->role->value;
        $this->editingMark = $this->mark($user);
        $this->js("document.getElementById('user-name').focus()");
    }

    public function cancel(): void
    {
        $this->reset('editingId', 'editingMark', 'name', 'email', 'role', 'password', 'password_confirmation');
        $this->resetValidation();
    }

    /**
     * @throws ValidationException
     */
    public function save(): void
    {
        $this->email = mb_strtolower(mb_trim($this->email));

        $rules = [
            ...$this->profileRules($this->editingId),
            'role' => ['required', Rule::enum(UserRole::class)],
        ];

        if (is_null($this->editingId)) {
            $rules['password'] = $this->passwordRules();
        }

        $this->validate($rules, attributes: ['name' => 'nome', 'email' => 'e-mail', 'role' => 'papel', 'password' => 'senha']);

        $data = [
            'name' => mb_trim($this->name),
            'email' => $this->email,
            'role' => UserRole::from($this->role),
        ];

        $saved = $this->runAction(function () use ($data): void {
            if (is_null($this->editingId)) {
                $user = new User;
                $user->forceFill([...$data, 'password' => $this->password])->save();

                $this->record('usuário criado', $user->id);

                return;
            }

            $this->change($this->editingId, $data, $this->editingMark);
        });

        if (! $saved) {
            return;
        }

        $this->cancel();
        $this->dispatch('toast', variant: 'success', text: 'Usuário salvo.');
    }

    public function setActive(int $userId, bool $active): void
    {
        $changed = $this->runAction(function () use ($userId, $active): void {
            $this->change($userId, ['active' => $active]);
        });

        if ($changed) {
            $this->dispatch('toast', variant: 'success', text: $active ? 'Acesso reativado.' : 'Acesso desativado.');
        }
    }

    public function openPassword(int $userId): void
    {
        $this->passwordUserId = $userId;
        $this->reset('newPassword', 'newPassword_confirmation');
        $this->resetValidation();
    }

    /**
     * A própria senha muda em Conta, que pede a atual.
     *
     * @throws ValidationException
     */
    public function setPassword(): void
    {
        $this->validate(['newPassword' => $this->passwordRules()], attributes: ['newPassword' => 'nova senha']);

        $saved = $this->runAction(function (): void {
            if ($this->passwordUserId === Auth::id()) {
                throw new DomainException('Troque a sua senha em Conta, Segurança.');
            }

            $user = User::query()->findOrFail($this->passwordUserId);
            $user->forceFill(['password' => $this->newPassword])->save();

            $this->record('senha definida pelo gerente', $user->id);
        });

        $this->dispatch('close-dialogs');
        $this->reset('newPassword', 'newPassword_confirmation');

        if ($saved) {
            $this->dispatch('toast', variant: 'success', text: 'Senha definida.');
        }
    }

    public function render(): View
    {
        $users = [];

        foreach (User::query()->orderByDesc('active')->orderBy('name')->get() as $user) {
            $users[] = [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->label(),
                'active' => $user->active,
                'self' => $user->id === Auth::id(),
            ];
        }

        return view('livewire.settings.users', [
            'users' => $users,
            'roles' => UserRole::cases(),
            'editingSelf' => $this->editingId === Auth::id(),
            'passwordUser' => User::query()->find($this->passwordUserId)?->name,
        ]);
    }

    /**
     * A regra do último gerente é conferida depois de gravar, dentro da mesma
     * transação: dois gerentes desativando um ao outro não passam os dois.
     *
     * @param  array<string, mixed>  $changes
     *
     * @throws DomainException
     */
    private function change(int $userId, array $changes, ?string $mark = null): void
    {
        DB::transaction(function () use ($userId, $changes, $mark): void {
            $user = User::query()->findOrFail($userId);

            if (! is_null($mark) && $mark !== $this->mark($user)) {
                throw new DomainException('Outra pessoa alterou este usuário. Clique em Editar de novo para ver o dado atual.');
            }

            $user->forceFill($changes);

            if ($user->id === Auth::id() && $user->isDirty(['role', 'active'])) {
                throw new DomainException('Você não pode desativar nem rebaixar o próprio acesso. Peça a outro gerente.');
            }

            $user->save();

            if (User::query()->where('role', UserRole::Manager)->where('active', true)->doesntExist()) {
                throw new DomainException('O sistema precisa de pelo menos um gerente ativo.');
            }
        });

        $this->record('usuário alterado', $userId);
    }

    private function mark(User $user): string
    {
        return json_encode([$user->name, $user->email, $user->role->value], JSON_THROW_ON_ERROR);
    }

    private function record(string $event, int $userId): void
    {
        Log::channel('daily')->info('[INFO] '.$event, ['user_id' => $userId, 'actor_id' => Auth::id()]);
    }
}
