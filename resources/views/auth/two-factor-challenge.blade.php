<x-layout title="Código de acesso" layout="guest">
    <div class="flex flex-col gap-6" x-data="{ recovery: @js($errors->has('recovery_code')) }">
        <div>
            <h1 class="page-title">Código de acesso</h1>
            <p x-show="! recovery" class="mt-1 text-sm text-ink-2">Digite o código de 6 dígitos do seu aplicativo autenticador.</p>
            <p x-show="recovery" x-cloak class="mt-1 text-sm text-ink-2">Digite um dos seus códigos de recuperação.</p>
        </div>

        <form method="POST" action="{{ route('two-factor.login.store') }}" class="flex flex-col gap-6">
            @csrf

            <div x-show="! recovery">
                <x-forms.input
                    name="code"
                    label="Código"
                    type="text"
                    inputmode="numeric"
                    maxlength="6"
                    autocomplete="one-time-code"
                    autofocus
                    x-bind:disabled="recovery"
                />
            </div>

            <div x-show="recovery" x-cloak>
                <x-forms.input
                    name="recovery_code"
                    label="Código de recuperação"
                    type="text"
                    autocomplete="off"
                    x-bind:disabled="! recovery"
                />
            </div>

            <x-forms.button variant="primary" type="submit">Continuar</x-forms.button>
            <x-forms.button variant="ghost" x-on:click="recovery = ! recovery">
                <span x-show="! recovery">Usar código de recuperação</span>
                <span x-show="recovery" x-cloak>Usar código do aplicativo</span>
            </x-forms.button>
        </form>
    </div>
</x-layout>
