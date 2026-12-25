@props([
    'label' => null,
    'field' => $attributes->wire('model')->value() ?: $attributes->get('name'),
])

<div class="grid gap-1.5">
    <label class="flex min-h-10 pointer-coarse:min-h-11 cursor-pointer items-center gap-2">
        <input
            type="checkbox"
            @error((string) $field) aria-invalid="true" aria-describedby="erro-{{ $field }}" @enderror
            {{ $attributes->class(['size-4.5 shrink-0 cursor-pointer accent-(--brand)']) }}
        />

        @if (filled($label))
            <span class="text-sm font-medium leading-tight">{{ $label }}</span>
        @endif
    </label>

    @error((string) $field)
        <p id="erro-{{ $field }}" class="field-error">{{ $message }}</p>
    @enderror
</div>
