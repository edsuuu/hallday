@props([
    'label' => null,
    'rows' => 4,
    'field' => $attributes->wire('model')->value() ?: $attributes->get('name'),
])

<div class="grid content-start gap-1.5">
    <label class="grid gap-1.5">
        @if (filled($label))
            <span class="text-sm font-semibold leading-tight">{{ $label }}</span>
        @endif

        <textarea
            rows="{{ $rows }}"
            @error((string) $field) aria-invalid="true" aria-describedby="erro-{{ $field }}" @enderror
            {{ $attributes->class(['field']) }}
        >{{ $slot }}</textarea>
    </label>

    @error((string) $field)
        <p id="erro-{{ $field }}" class="field-error">{{ $message }}</p>
    @enderror
</div>
