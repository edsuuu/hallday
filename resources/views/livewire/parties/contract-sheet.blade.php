<main class="mx-auto max-w-3xl p-4 md:p-8 print:max-w-none print:p-0">
    <div class="mb-6 flex flex-wrap justify-between gap-3 print:hidden">
        <a href="{{ $partyUrl }}" class="inline-flex min-h-10 pointer-coarse:min-h-11 items-center text-sm font-medium underline">Voltar para a festa</a>
        @if (! is_null($body))
            <x-forms.button onclick="window.print()">Imprimir</x-forms.button>
        @endif
    </div>

    @if ($outdated)
        <p role="status" class="mb-4 notice notice-danger print:hidden">
            Contrato desatualizado, gere de novo antes de imprimir.
        </p>
    @endif

    @if (is_null($body))
        <p class="blank">O contrato desta festa ainda não foi gerado.</p>
    @else
        <article class="sheet p-5 text-sm break-words whitespace-pre-wrap md:p-8 print:rounded-none print:border-0 print:p-0">{{ $body }}</article>
    @endif
</main>
