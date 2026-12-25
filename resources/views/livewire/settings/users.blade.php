<div>
    <h1 class="page-title">Usuários</h1>
    <p class="mt-1 text-sm text-ink-2">Quem saiu da equipe é desativado: perde o acesso na hora e continua no histórico. O sistema não envia e-mail, então passe a senha à pessoa.</p>

    <div class="mt-6 grid grid-cols-1 gap-8">
        <form wire:submit="save" class="grid gap-4 sheet p-5 @lg:grid-cols-2">
            <h2 class="section-title @lg:col-span-2">{{ is_null($editingId) ? 'Novo usuário' : 'Editar usuário' }}</h2>

            <x-forms.input wire:model="name" id="user-name" label="Nome" required maxlength="255" />
            <x-forms.input wire:model="email" label="E-mail" type="email" required maxlength="255" autocomplete="off" />
            <div class="@lg:col-span-2">
                <x-forms.select wire:model="role" label="Papel" :disabled="$editingSelf">
                    @foreach ($roles as $case)
                        <option value="{{ $case->value }}">{{ $case->label() }}</option>
                    @endforeach
                </x-forms.select>
            </div>

            @if (is_null($editingId))
                <x-forms.input wire:model="password" label="Senha" type="password" viewable required autocomplete="new-password" />
                <x-forms.input wire:model="password_confirmation" label="Repita a senha" type="password" viewable required autocomplete="new-password" />
            @endif

            <div class="flex flex-wrap gap-2 @lg:col-span-2">
                <x-forms.button type="submit" wire:loading.attr="disabled" wire:target="save">Salvar usuário</x-forms.button>
                @if (! is_null($editingId))
                    <x-forms.button variant="ghost" wire:click="cancel">Cancelar edição</x-forms.button>
                @endif
            </div>
        </form>

        <div class="min-w-0 sheet">
            <ul class="divide-y divide-line">
                @foreach ($users as $user)
                    <li wire:key="user-{{ $user['id'] }}" class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <span class="min-w-0 flex-1 basis-48 break-words">
                            <strong class="block">{{ $user['name'] }}@if ($user['self']) (você)@endif</strong>
                            <span class="block text-sm break-all text-ink-2">{{ $user['email'] }}</span>
                            <span class="block text-sm">{{ $user['role'] }}</span>
                            @if (! $user['active'])
                                <span class="mt-1 inline-block badge is-open">Desativado</span>
                            @endif
                        </span>
                        <span class="flex flex-wrap gap-2">
                            <x-forms.button variant="outline" wire:click="edit({{ $user['id'] }})" aria-label="Editar {{ $user['name'] }}">Editar</x-forms.button>
                            @if ($user['self'])
                                <a href="{{ route('security.edit') }}" class="btn btn-ghost">Trocar minha senha</a>
                            @else
                                <x-forms.button variant="outline" x-data x-on:click="$wire.openPassword({{ $user['id'] }}).then(() => document.getElementById('password-dialog').showModal())" aria-label="Definir nova senha de {{ $user['name'] }}">Nova senha</x-forms.button>
                                <x-forms.button variant="ghost" wire:click="setActive({{ $user['id'] }}, {{ $user['active'] ? 'false' : 'true' }})" wire:loading.attr="disabled" aria-label="{{ $user['active'] ? 'Desativar' : 'Reativar' }} {{ $user['name'] }}">{{ $user['active'] ? 'Desativar' : 'Reativar' }}</x-forms.button>
                            @endif
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    <x-dialog id="password-dialog" title="Definir nova senha">
        <form wire:submit="setPassword" class="grid gap-5">
            <p class="text-sm break-words text-ink-2">{{ $passwordUser }} passa a entrar com esta senha. O e-mail não é avisado.</p>

            <x-forms.input wire:model="newPassword" label="Nova senha" type="password" viewable required autocomplete="new-password" />
            <x-forms.input wire:model="newPassword_confirmation" label="Repita a nova senha" type="password" viewable required autocomplete="new-password" />

            <div class="flex justify-end gap-2">
                <x-forms.button variant="ghost" x-on:click="$el.closest('dialog').close()">Voltar</x-forms.button>
                <x-forms.button type="submit" wire:loading.attr="disabled" wire:target="setPassword">Definir senha</x-forms.button>
            </div>
        </form>
    </x-dialog>
</div>
