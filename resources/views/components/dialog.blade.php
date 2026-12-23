@props(['id', 'title'])

{{-- Abre com document.getElementById(id).showModal() e fecha pelo evento close-dialogs. --}}
<dialog
    id="{{ $id }}"
    aria-labelledby="{{ $id }}-title"
    wire:ignore.self
    x-data
    x-on:close-dialogs.window="$el.close()"
    {{ $attributes->class('sheet m-auto w-[min(28rem,calc(100vw-2rem))] p-6 text-ink shadow-(--shadow) backdrop:bg-black/60') }}
>
    <h2 id="{{ $id }}-title" class="section-title">{{ $title }}</h2>

    <div class="mt-4">
        {{ $slot }}
    </div>
</dialog>
