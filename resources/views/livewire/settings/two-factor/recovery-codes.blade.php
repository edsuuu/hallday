<div
    class="sheet space-y-6 py-6"
    x-data="{ showRecoveryCodes: false }"
>
    <div class="space-y-2 px-6">
        <div class="flex items-center gap-2">
            <x-icon name="lock-closed" class="size-4" />
            <h3 class="section-title">{{ __('2FA recovery codes') }}</h3>
        </div>

        <p class="text-sm text-ink-2">
            {{ __('Recovery codes let you regain access if you lose your 2FA device. Store them in a secure password manager.') }}
        </p>
    </div>

    <div class="px-6">
        <div class="flex flex-col gap-3 @lg:flex-row @lg:items-center @lg:justify-between">
            <x-forms.button
                x-show="! showRecoveryCodes"
                variant="primary"
                x-on:click="showRecoveryCodes = true"
                aria-controls="recovery-codes-section"
                x-bind:aria-expanded="showRecoveryCodes"
            >
                <x-icon name="eye" class="size-4" />
                {{ __('View recovery codes') }}
            </x-forms.button>

            <x-forms.button
                x-show="showRecoveryCodes"
                x-cloak
                variant="primary"
                x-on:click="showRecoveryCodes = false"
                aria-controls="recovery-codes-section"
                x-bind:aria-expanded="showRecoveryCodes"
            >
                <x-icon name="eye-slash" class="size-4" />
                {{ __('Hide recovery codes') }}
            </x-forms.button>

            @if (filled($recoveryCodes))
                <x-forms.button
                    x-show="showRecoveryCodes"
                    x-cloak
                    variant="filled"
                    wire:click="regenerateRecoveryCodes"
                >
                    <x-icon name="arrow-path" class="size-4" />
                    {{ __('Regenerate codes') }}
                </x-forms.button>
            @endif
        </div>

        <div
            x-show="showRecoveryCodes"
            x-transition
            x-cloak
            id="recovery-codes-section"
            class="relative overflow-hidden"
            x-bind:aria-hidden="! showRecoveryCodes"
        >
            <div class="mt-3 space-y-3">
                @error('recoveryCodes')
                    <div class="notice flex items-start gap-2 notice-danger">
                        <x-icon name="x-circle" class="size-5 shrink-0" />
                        {{ $message }}
                    </div>
                @enderror

                @if (filled($recoveryCodes))
                    <div
                        class="grid gap-1 bg-surface-2 p-4 font-mono text-sm"
                        role="list"
                        aria-label="{{ __('Recovery codes') }}"
                    >
                        @foreach ($recoveryCodes as $code)
                            <div
                                role="listitem"
                                class="select-text"
                                wire:loading.class="opacity-50 animate-pulse"
                            >
                                {{ $code }}
                            </div>
                        @endforeach
                    </div>

                    <p class="text-xs text-ink-2">
                        {{ __('Each recovery code can be used once to access your account and will be removed after use. If you need more, click Regenerate codes above.') }}
                    </p>
                @endif
            </div>
        </div>
    </div>
</div>
