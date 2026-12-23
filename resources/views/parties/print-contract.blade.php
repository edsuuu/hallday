<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />

        <title>Contrato - {{ config('app.name') }}</title>

        <link rel="icon" href="/favicon.svg" type="image/svg+xml">

        @vite(['resources/css/app.css'])
    </head>
    {{-- Sem o script de tema: papel é sempre claro. --}}
    <body class="bg-paper font-sans text-ink print:bg-white">
        <livewire:parties.contract-sheet :party-id="(int) request()->route('party')" />
    </body>
</html>
