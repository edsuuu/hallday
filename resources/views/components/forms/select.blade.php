@props([
    'label' => null,
    'field' => $attributes->wire('model')->value() ?: $attributes->get('name'),
])

<div class="grid content-start gap-1.5">
    <label class="grid gap-1.5">
        @if (filled($label))
            <span class="text-sm font-semibold leading-tight">{{ $label }}</span>
        @endif

        <span class="relative block">
            <select
                @error((string) $field) aria-invalid="true" aria-describedby="erro-{{ $field }}" @enderror
                {{ $attributes->class(['field appearance-none pe-9 text-ellipsis']) }}
            >
                {{ $slot }}
            </select>

            <x-icon name="chevron-down" class="pointer-events-none absolute end-3 top-1/2 size-4 -translate-y-1/2 text-ink-2" />
        </span>
    </label>

    @error((string) $field)
        <p id="erro-{{ $field }}" class="field-error">{{ $message }}</p>
    @enderror
</div>
