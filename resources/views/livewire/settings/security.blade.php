<x-settings.layout
    active="security.edit"
    :heading="__('Update password')"
    :subheading="__('Ensure your account is using a long, random password to stay secure')"
>
    <form method="POST" wire:submit="updatePassword" class="mt-6 space-y-6">
        <x-forms.input
            wire:model="current_password"
            :label="__('Current password')"
            type="password"
            required
            autocomplete="current-password"
            viewable
        />

        <x-forms.input
            wire:model="password"
            :label="__('New password')"
            type="password"
            required
            autocomplete="new-password"
            viewable
        />

        <x-forms.input
            wire:model="password_confirmation"
            :label="__('Confirm password')"
            type="password"
            required
            autocomplete="new-password"
            viewable
        />

        <div class="flex items-center gap-4">
            <x-forms.button variant="primary" type="submit" data-test="update-password-button">{{ __('Save') }}</x-forms.button>
        </div>
    </form>

    @if ($canManageTwoFactor)
        <section class="mt-12">
            <h2 class="section-title">{{ __('Two-factor authentication') }}</h2>
            <p class="text-sm text-ink-2">{{ __('Manage your two-factor authentication settings') }}</p>

            <div class="mx-auto mt-5 flex w-full flex-col space-y-6 text-sm">
                @if ($twoFactorEnabled)
                    <div class="space-y-4">
                        <p class="text-sm text-ink-2">
                            {{ __('You will be prompted for a secure, random pin during login, which you can retrieve from the TOTP-supported application on your phone.') }}
                        </p>

                        <div class="flex justify-start">
                            <x-forms.button variant="danger" wire:click="disable">
                                {{ __('Disable 2FA') }}
                            </x-forms.button>
                        </div>

                        <livewire:settings.two-factor.recovery-codes :$requiresConfirmation />
                    </div>
                @else
                    <div class="space-y-4">
                        <p class="text-sm text-ink-2">
                            {{ __('When you enable two-factor authentication, you will be prompted for a secure pin during login. This pin can be retrieved from a TOTP-supported application on your phone.') }}
                        </p>

                        <x-forms.button variant="primary" wire:click="enable">
                            {{ __('Enable 2FA') }}
                        </x-forms.button>
                    </div>
                @endif
            </div>
        </section>

        <dialog
            aria-labelledby="two-factor-title"
            wire:ignore.self
            x-data
            x-effect="$wire.showModal ? ($el.open || $el.showModal()) : $el.close()"
            x-on:close="$wire.showModal && $wire.closeModal()"
            class="sheet m-auto w-[min(28rem,calc(100vw-2rem))] p-6 text-ink shadow-(--shadow) backdrop:bg-black/60"
        >
            <div class="flex items-start justify-between gap-3">
                <h2 id="two-factor-title" class="section-title">{{ $this->modalConfig['title'] }}</h2>

                <button
                    type="button"
                    x-on:click="$el.closest('dialog').close()"
                    aria-label="{{ __('Close') }}"
                    class="-me-2 -mt-2 flex size-10 pointer-coarse:size-11 shrink-0 cursor-pointer items-center justify-center text-ink-2 hover:text-ink"
                >
                    <x-icon name="x-mark" />
                </button>
            </div>

            <p class="mt-2 text-sm text-ink-2">{{ $this->modalConfig['description'] }}</p>

            <div class="mt-5 space-y-6">
                @if ($showVerificationStep)
                    <div class="space-y-6">
                        <div
                            class="flex flex-col items-center justify-center space-y-3"
                            x-data
                            x-init="$nextTick(() => $el.querySelector('input')?.focus())"
                        >
                            <x-forms.input
                                wire:model="code"
                                name="code"
                                type="text"
                                inputmode="numeric"
                                maxlength="6"
                                autocomplete="one-time-code"
                                aria-label="{{ __('Authentication code') }}"
                                class="text-center text-2xl tracking-[0.5em]"
                            />
                        </div>

                        <div class="flex items-center gap-3">
                            <x-forms.button variant="outline" class="flex-1" wire:click="resetVerification">
                                {{ __('Back') }}
                            </x-forms.button>

                            <x-forms.button
                                variant="primary"
                                class="flex-1"
                                wire:click="confirmTwoFactor"
                                x-bind:disabled="$wire.code.length < 6"
                            >
                                {{ __('Confirm') }}
                            </x-forms.button>
                        </div>
                    </div>
                @else
                    @error('setupData')
                        <div class="notice flex items-start gap-2 notice-danger">
                            <x-icon name="x-circle" class="size-5 shrink-0" />
                            {{ $message }}
                        </div>
                    @enderror

                    <div class="flex justify-center">
                        <div class="relative aspect-square w-64 overflow-hidden border border-line bg-white">
                            @empty($qrCodeSvg)
                                <div class="absolute inset-0 flex animate-pulse items-center justify-center bg-surface">
                                    <x-icon name="loading" class="size-6 text-ink-2" />
                                </div>
                            @else
                                <div class="flex h-full items-center justify-center p-4">
                                    <div class="bg-white p-3">
                                        {!! $qrCodeSvg !!}
                                    </div>
                                </div>
                            @endempty
                        </div>
                    </div>

                    <div>
                        <x-forms.button
                            :disabled="$errors->has('setupData')"
                            variant="primary"
                            class="w-full"
                            wire:click="showVerificationIfNecessary"
                        >
                            {{ $this->modalConfig['buttonText'] }}
                        </x-forms.button>
                    </div>

                    <div class="space-y-4">
                        <div class="relative flex w-full items-center justify-center">
                            <div class="absolute inset-0 top-1/2 h-px w-full bg-line"></div>
                            <span class="relative bg-surface px-2 text-sm text-ink-2">
                                {{ __('or, enter the code manually') }}
                            </span>
                        </div>

                        <div
                            class="flex items-center space-x-2"
                            x-data="{
                                copied: false,
                                async copy() {
                                    try {
                                        await navigator.clipboard.writeText(@js($manualSetupKey));
                                        this.copied = true;
                                        setTimeout(() => this.copied = false, 1500);
                                    } catch (error) {
                                        console.warn('[WARN] falha ao copiar a chave para a área de transferência', error);
                                    }
                                }
                            }"
                        >
                            <div class="flex w-full items-stretch rounded-sm border border-line-strong">
                                @empty($manualSetupKey)
                                    <div class="flex w-full items-center justify-center bg-surface-2 p-3">
                                        <x-icon name="loading" class="size-4 text-ink-2" />
                                    </div>
                                @else
                                    <input
                                        type="text"
                                        readonly
                                        aria-label="Chave de configuração"
                                        value="{{ $manualSetupKey }}"
                                        class="w-full bg-transparent p-3"
                                    />

                                    <button
                                        type="button"
                                        x-on:click="copy()"
                                        aria-label="{{ __('Copy setup key') }}"
                                        class="cursor-pointer border-s border-line-strong px-3 transition-colors"
                                    >
                                        <x-icon name="document-duplicate" x-show="! copied" class="size-5" />
                                        <x-icon name="check" x-show="copied" x-cloak class="size-5 text-confirmed" />
                                    </button>
                                @endempty
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </dialog>
    @endif
</x-settings.layout>
