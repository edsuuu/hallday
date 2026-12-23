<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <meta name="theme-color" content="#a32817" />

        <title>{{ filled($title) ? $title.' - '.config('app.name') : config('app.name') }}</title>

        <link rel="icon" href="/favicon.svg" type="image/svg+xml">

        <script>
            (() => {
                const appearance = localStorage.getItem('appearance') ?? 'system';

                document.documentElement.classList.toggle(
                    'dark',
                    appearance === 'dark' || (appearance === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches),
                );
            })();
        </script>

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles
    </head>
    <body class="min-h-screen bg-paper font-sans text-ink">
        <a href="#conteudo" class="skip-link">Pular para o conteúdo</a>

        @if ($layout === 'sidebar')
            <div class="cover-gutter flex min-h-screen" x-data="{ sidebarOpen: false }">
                <x-sidebar />

                <div class="flex min-w-0 flex-1 flex-col">
                    <header class="cover flex items-center gap-2 px-2 py-2 lg:hidden print:hidden">
                        <button
                            type="button"
                            x-on:click="sidebarOpen = true"
                            x-bind:aria-expanded="sidebarOpen"
                            aria-label="Abrir menu"
                            class="flex size-11 cursor-pointer items-center justify-center rounded-sm hover:bg-(--cover-strong)"
                        >
                            <x-icon name="bars-2" />
                        </button>

                        <x-app-logo :href="route('today')" class="min-h-10" wire:navigate />
                    </header>

                    <main id="conteudo" tabindex="-1" class="flex-1 p-4 pb-20 outline-none md:p-8 md:pb-20">
                        {{ $slot }}
                    </main>
                </div>
            </div>
        @else
            {{-- A capa do livro, com a etiqueta colada no meio. --}}
            <main id="conteudo" tabindex="-1" class="cover flex min-h-screen flex-col items-center justify-center gap-8 p-4 outline-none">
                <x-app-logo href="/" class="text-3xl" />

                <div class="cover-panel w-full max-w-sm p-1.5">
                    <div class="border border-line-strong p-5 sm:p-7">
                        {{ $slot }}
                    </div>
                </div>
            </main>
        @endif

        <x-toast />

        @livewireScripts
    </body>
</html>
