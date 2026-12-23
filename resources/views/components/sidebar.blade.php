@props([
    'items' => [
        'today' => 'Hoje',
        'calendar' => 'Calendário',
        'parties.index' => 'Festas',
        'finance' => 'Financeiro',
        'tasks' => 'Tarefas',
        'customers' => 'Clientes',
    ],
    'settings' => [
        'settings.spaces' => 'Espaços',
        'settings.packages' => 'Pacotes',
        'settings.contract' => 'Modelo de contrato',
        'settings.tasks' => 'Modelos de tarefa',
        'settings.users' => 'Usuários',
    ],
])

<div
    x-show="sidebarOpen"
    x-transition.opacity
    x-cloak
    x-on:click="sidebarOpen = false"
    class="fixed inset-0 z-40 bg-black/60 lg:hidden"
></div>

<aside
    x-trap.inert.noscroll="sidebarOpen"
    class="cover fixed inset-y-0 start-0 z-50 flex w-60 shrink-0 flex-col gap-4 overflow-x-hidden overflow-y-auto p-4 transition-[translate,visibility] duration-(--dur-2) print:hidden max-lg:invisible max-lg:-translate-x-full lg:sticky lg:top-0 lg:h-screen"
    x-bind:class="{ 'max-lg:visible! max-lg:translate-x-0!': sidebarOpen }"
    x-on:keydown.escape.window="sidebarOpen = false"
>
    <button
        type="button"
        x-on:click="sidebarOpen = false"
        aria-label="Fechar menu"
        class="flex size-10 shrink-0 cursor-pointer items-center justify-center self-end rounded-sm hover:bg-(--cover-strong) lg:hidden"
    >
        <x-icon name="x-mark" />
    </button>

    <x-app-logo :href="route('today')" class="min-h-10 px-2" wire:navigate />

    <nav aria-label="Principal" class="flex flex-col gap-0.5">
        @foreach ($items as $route => $label)
            <x-nav-link :$route :$label />
        @endforeach

        @can('manage-settings')
            <p class="mt-4 mb-1 border-t border-current/40 px-3 pt-4 text-sm font-semibold">Configurações</p>

            @foreach ($settings as $route => $label)
                <x-nav-link :$route :$label />
            @endforeach
        @endcan
    </nav>

    <div class="flex-1"></div>

    <x-user-menu position="top" />
</aside>
