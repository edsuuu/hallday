@props([
    'position' => 'bottom',
    'align' => 'start',
])

<div
    x-data="{ open: false }"
    x-on:click.outside="open = false"
    x-on:keydown.escape.window="open = false"
    class="relative"
>
    <button
        type="button"
        x-on:click="open = ! open"
        x-bind:aria-expanded="open"
        aria-label="Conta de {{ auth()->user()->name }}"
        data-test="sidebar-menu-button"
        class="flex w-full cursor-pointer items-center gap-2 rounded-sm p-1 text-start hover:bg-(--cover-strong)"
    >
        <span class="flex size-8 shrink-0 items-center justify-center rounded-sm bg-surface text-xs font-bold text-ink">
            {{ auth()->user()->initials() }}
        </span>

        <span class="min-w-0 flex-1 text-sm leading-tight font-medium wrap-anywhere">
            {{ auth()->user()->name }}
        </span>

        <x-icon name="chevrons-up-down" class="size-4" />
    </button>

    <div
        x-show="open"
        x-transition
        x-cloak
        @class([
            'cover-panel absolute z-50 w-60 max-w-full p-1',
            'bottom-full mb-2' => $position === 'top',
            'top-full mt-2' => $position === 'bottom',
            'start-0' => $align === 'start',
            'end-0' => $align === 'end',
        ])
    >
        <div class="flex items-center gap-2 px-2 py-1.5">
            <span class="flex size-8 shrink-0 items-center justify-center rounded-sm bg-surface-2 text-xs font-semibold text-ink">
                {{ auth()->user()->initials() }}
            </span>

            <div class="grid min-w-0 flex-1 text-sm leading-tight wrap-anywhere">
                <span class="font-medium text-ink">{{ auth()->user()->name }}</span>
                <span class="text-ink-2">{{ auth()->user()->email }}</span>
            </div>
        </div>

        <div class="my-1 h-px bg-surface-2"></div>

        <a
            href="{{ route('profile.edit') }}"
            wire:navigate
            class="flex items-center gap-2 rounded-sm px-2 py-2.5 text-sm text-ink hover:bg-surface-2"
        >
            <x-icon name="cog" class="size-4" />
            Minha conta
        </a>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button
                type="submit"
                data-test="logout-button"
                class="flex w-full cursor-pointer items-center gap-2 rounded-sm px-2 py-2.5 text-sm text-ink hover:bg-surface-2"
            >
                <x-icon name="arrow-right-start-on-rectangle" class="size-4" />
                {{ __('Log out') }}
            </button>
        </form>
    </div>
</div>
