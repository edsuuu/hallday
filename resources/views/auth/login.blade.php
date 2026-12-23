<x-layout title="Entrar" layout="guest">
    <div class="flex flex-col gap-6">
        <h1 class="page-title">Entrar</h1>

        @if (request()->boolean('desativado'))
            <p role="alert" class="notice notice-danger">Seu acesso foi desativado. Fale com o gerente.</p>
        @endif

        @if (session('status'))
            <p role="status" class="text-sm font-medium">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-6">
            @csrf

            <x-forms.input name="email" value="{{ old('email') }}" label="E-mail" type="email" required autofocus autocomplete="username" />
            <x-forms.input name="password" label="Senha" type="password" required autocomplete="current-password" viewable />
            <x-forms.checkbox name="remember" label="Lembrar de mim" />

            <x-forms.button variant="primary" type="submit">Entrar</x-forms.button>
        </form>

        <p class="text-sm text-ink-2">Esqueceu a senha? Peça ao gerente para definir outra.</p>
    </div>
</x-layout>
