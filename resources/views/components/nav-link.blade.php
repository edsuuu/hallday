@props(['route', 'label'])

<a
    href="{{ route($route) }}"
    wire:navigate
    @if (request()->routeIs($route)) aria-current="page" @endif
    class="cover-link"
>{{ $label }}</a>
