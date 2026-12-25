@props(['label', 'title', 'active' => false])

{{-- Aba mais curta, que abre uma folha de índice por cima do livro. --}}
<div
    x-data="{ open: false }"
    x-on:click.outside="open = false"
    x-on:keydown.escape="open && (open = false, $refs.tab.focus())"
    x-on:focusout="$el.contains($event.relatedTarget) || $event.relatedTarget === null || (open = false)"
    class="index-menu"
>
    <button
        type="button"
        x-ref="tab"
        x-on:click="open = ! open"
        x-bind:aria-expanded="open"
        {{ $attributes->class(['index-tab index-tab-short', 'is-active' => $active]) }}
    >{{ $label }}</button>

    <div x-show="open" x-cloak class="index-sheet">
        <p class="section-title px-3 pt-1 pb-2 wrap-anywhere">{{ $title }}</p>

        {{ $slot }}
    </div>
</div>
