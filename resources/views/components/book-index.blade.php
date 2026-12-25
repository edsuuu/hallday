@props([
    'items' => [
        'today' => ['Hoje', 'today'],
        'calendar' => ['Calendário', 'calendar'],
        'parties.index' => ['Festas', 'parties.*'],
        'finance' => ['Financeiro', 'finance'],
        'tasks' => ['Tarefas', 'tasks'],
        'customers' => ['Clientes', 'customers'],
    ],
    'settings' => [
        'settings.spaces' => 'Espaços',
        'settings.packages' => 'Pacotes',
        'settings.contract' => 'Modelo de contrato',
        'settings.tasks' => 'Modelos de tarefa',
        'settings.users' => 'Usuários',
    ],
])

{{-- As abas de índice, na borda direita do livro. Na tela estreita viram etiquetas no alto. --}}
<div class="book-index">
    <nav aria-label="Principal">
        @foreach ($items as $route => [$label, $pattern])
            <a
                href="{{ route($route) }}"
                wire:navigate
                @if (request()->routeIs($pattern)) aria-current="{{ request()->routeIs($route) ? 'page' : 'true' }}" @endif
                class="index-tab"
            >{{ $label }}</a>
        @endforeach

        @can('manage-settings')
            <x-index-menu label="Configurações" title="Configurações" :active="request()->routeIs('settings.*')">
                @foreach ($settings as $route => $label)
                    <a href="{{ route($route) }}" wire:navigate @if (request()->routeIs($route)) aria-current="page" @endif class="index-line">{{ $label }}</a>
                @endforeach
            </x-index-menu>
        @endcan
    </nav>

    <x-index-menu
        :label="auth()->user()->initials()"
        :title="auth()->user()->name"
        :active="request()->routeIs('profile.edit', 'appearance.edit', 'security.edit')"
        aria-label="Conta de {{ auth()->user()->name }}"
        data-test="sidebar-menu-button"
    >
        <p class="px-3 pb-2 text-sm wrap-anywhere text-ink-2">{{ auth()->user()->email }}</p>

        <a href="{{ route('profile.edit') }}" wire:navigate class="index-line">Minha conta</a>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" data-test="logout-button" class="index-line">{{ __('Log out') }}</button>
        </form>
    </x-index-menu>
</div>
