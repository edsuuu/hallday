<x-layout title="Confirmar senha" layout="guest">
    <div class="flex flex-col gap-6">
        <div>
            <h1 class="page-title">Confirme sua senha</h1>
            <p class="mt-1 text-sm text-ink-2">Esta área pede a senha de novo antes de continuar.</p>
        </div>

        <form method="POST" action="{{ route('password.confirm.store') }}" class="flex flex-col gap-6">
            @csrf

            <x-forms.input name="password" label="Senha" type="password" required autofocus autocomplete="current-password" viewable />

            <x-forms.button variant="primary" type="submit">Confirmar</x-forms.button>
        </form>
    </div>
</x-layout>
