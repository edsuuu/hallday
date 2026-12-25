<x-settings.layout
    active="appearance.edit"
    :heading="__('Appearance')"
    :subheading="__('Update the appearance settings for your account')"
>
    <div
        x-data="{ appearance: window.appearance.current }"
        role="group"
        aria-label="{{ __('Appearance') }}"
        class="grid gap-2 @lg:grid-cols-3"
    >
        <button
            type="button"
            x-on:click="appearance = 'light'; window.appearance.set('light')"
            x-bind:aria-pressed="appearance === 'light'"
            class="btn btn-outline aria-pressed:border-ink aria-pressed:bg-ink aria-pressed:text-paper"
        >
            <x-icon name="sun" class="size-4" />
            {{ __('Light') }}
        </button>

        <button
            type="button"
            x-on:click="appearance = 'dark'; window.appearance.set('dark')"
            x-bind:aria-pressed="appearance === 'dark'"
            class="btn btn-outline aria-pressed:border-ink aria-pressed:bg-ink aria-pressed:text-paper"
        >
            <x-icon name="moon" class="size-4" />
            {{ __('Dark') }}
        </button>

        <button
            type="button"
            x-on:click="appearance = 'system'; window.appearance.set('system')"
            x-bind:aria-pressed="appearance === 'system'"
            class="btn btn-outline aria-pressed:border-ink aria-pressed:bg-ink aria-pressed:text-paper"
        >
            <x-icon name="computer-desktop" class="size-4" />
            {{ __('System') }}
        </button>
    </div>
</x-settings.layout>
