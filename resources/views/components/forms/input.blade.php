@props([
    'label' => null,
    'type' => 'text',
    'viewable' => false,
    'field' => $attributes->wire('model')->value() ?: $attributes->get('name'),
])

<div class="grid grid-cols-1 content-start gap-1.5">
    <div class="relative" @if ($viewable) x-data="{ visible: false }" @endif>
        <label class="grid grid-cols-1 gap-1.5">
            @if (filled($label))
                <span class="text-sm font-semibold leading-tight">{{ $label }}</span>
            @endif

            <input
                @if ($viewable)
                    type="password"
                    x-bind:type="visible ? 'text' : 'password'"
                @else
                    type="{{ $type }}"
                @endif
                @error((string) $field) aria-invalid="true" aria-describedby="erro-{{ $field }}" @enderror
                {{ $attributes->class(['field', 'pe-11' => $viewable]) }}
            />
        </label>

        @if ($viewable)
            <button
                type="button"
                x-on:click="visible = ! visible"
                x-bind:aria-label="visible ? '{{ __('Hide password') }}' : '{{ __('Show password') }}'"
                class="absolute end-0 bottom-0 flex size-10 pointer-coarse:size-11 cursor-pointer items-center justify-center text-ink-2 hover:text-ink"
            >
                <x-icon name="eye" x-show="! visible" class="size-4" />
                <x-icon name="eye-slash" x-show="visible" x-cloak class="size-4" />
            </button>
        @endif
    </div>

    @error((string) $field)
        <p id="erro-{{ $field }}" class="field-error">{{ $message }}</p>
    @enderror
</div>
