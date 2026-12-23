@props([
    'variant' => 'primary',
    'type' => 'button',
])

<button
    type="{{ $type }}"
    {{ $attributes->class([
        'btn',
        'btn-primary' => $variant === 'primary',
        'btn-danger' => $variant === 'danger',
        'btn-filled' => $variant === 'filled',
        'btn-outline' => $variant === 'outline',
        'btn-ghost' => $variant === 'ghost',
    ]) }}
>
    {{ $slot }}
</button>
