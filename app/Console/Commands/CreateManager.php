<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Concerns\PasswordValidationRules;
use App\Domain\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

#[Signature('app:create-manager')]
#[Description('Cria um gerente, ou devolve o acesso a um gerente que já existe')]
final class CreateManager extends Command
{
    use PasswordValidationRules;

    public function handle(): int
    {
        $email = Str::lower($this->answer('E-mail'));
        $user = User::query()->where('email', $email)->first();

        if (! is_null($user) && ! $this->confirm(sprintf('%s já existe. Definir nova senha, reativar como gerente e desligar o 2FA?', $email))) {
            $this->line('Nada foi alterado.');

            return self::SUCCESS;
        }

        $input = [
            'email' => $email,
            'name' => $user->name ?? $this->answer('Nome'),
            'password' => $this->secretAnswer('Senha'),
            'password_confirmation' => $this->secretAnswer('Repita a senha'),
        ];

        $validator = Validator::make($input, [
            'email' => ['required', 'email', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'password' => $this->passwordRules(),
        ], attributes: ['email' => 'e-mail', 'name' => 'nome', 'password' => 'senha']);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        ($user ?? new User)->forceFill([
            'email' => $email,
            'name' => $input['name'],
            'password' => $input['password'],
            'role' => UserRole::Manager,
            'active' => true,
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        $this->info(sprintf('Gerente %s pronto para entrar.', $email));

        return self::SUCCESS;
    }

    private function answer(string $question): string
    {
        $answer = $this->ask($question);

        return is_string($answer) ? mb_trim($answer) : '';
    }

    private function secretAnswer(string $question): string
    {
        $answer = $this->secret($question);

        return is_string($answer) ? $answer : '';
    }
}
