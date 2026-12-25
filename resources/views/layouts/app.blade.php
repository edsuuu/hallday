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
    <body class="min-h-screen font-sans text-ink">
        <a href="#{{ $layout === 'book' && $opensAtMonth ? 'mes' : 'conteudo' }}" class="skip-link">Pular para o conteúdo</a>

        @if ($layout === 'book')
            {{-- Abaixo de 64rem só uma página aparece: o mês em /calendario, a direita em todo o resto. --}}
            <main @class(['book', 'opens-at-month' => $opensAtMonth])>
                <section id="mes" tabindex="-1" aria-label="Calendário" class="page page-left">
                    <livewire:calendar.month :$day :party-id="$partyId" :is-main="$opensAtMonth" />
                </section>

                <div id="conteudo" tabindex="-1" class="page page-right">
                    <div class="@container">
                        {{ $slot }}
                    </div>
                </div>

                <x-book-index />
            </main>
        @else
            {{-- O livro fechado, com a etiqueta colada na capa. --}}
            <main id="conteudo" tabindex="-1" class="closed-book">
                <x-app-logo href="/" class="text-3xl" />

                <div class="cover-label">
                    {{ $slot }}
                </div>
            </main>
        @endif

        <x-toast />

        @livewireScripts
    </body>
</html>
