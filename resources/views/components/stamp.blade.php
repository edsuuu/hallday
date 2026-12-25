@props(['status'])

{{-- O carimbo só bate quando a situação muda com a ficha aberta, nunca ao abrir a página. --}}
<span
    x-data
    x-init="
        const sheet = $el.closest('[data-status]');
        if (sheet && sheet.dataset.status !== '{{ $status->value }}') {
            sheet.dataset.status = '{{ $status->value }}';
            $el.classList.add('stamp-in');
        }
    "
    {{ $attributes->class([
        'stamp',
        'is-quote' => $status->value === 'quote',
        'is-held' => $status->value === 'held',
        'is-confirmed' => $status->value === 'confirmed',
        'is-done' => $status->value === 'done',
        'is-cancelled' => $status->value === 'cancelled',
    ]) }}
>{{ $status->label() }}</span>
