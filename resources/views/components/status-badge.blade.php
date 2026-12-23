@props(['status'])

<span {{ $attributes->class([
    'badge',
    'is-quote' => $status->value === 'quote',
    'is-held' => $status->value === 'held',
    'is-confirmed' => $status->value === 'confirmed',
    'is-done' => $status->value === 'done',
    'is-cancelled' => $status->value === 'cancelled',
]) }}>{{ $status->label() }}</span>
