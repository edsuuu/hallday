@props(['paginator'])

@if ($paginator->hasPages())
    <nav aria-label="Páginas" class="mt-4 flex items-center justify-between gap-3 text-sm">
        <x-forms.button variant="outline" wire:click="previousPage" :disabled="$paginator->onFirstPage()">Anterior</x-forms.button>
        <span class="text-ink-2 tabular-nums">Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</span>
        <x-forms.button variant="outline" wire:click="nextPage" :disabled="! $paginator->hasMorePages()">Próxima</x-forms.button>
    </nav>
@endif
