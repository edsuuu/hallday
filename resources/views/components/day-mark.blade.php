@props(['entry'])

{{-- A festa dentro do quadrado do dia. Quem se clica é o dia; o nome inteiro está na página dele. --}}
<span
    data-party="{{ $entry['id'] }}"
    @class([
        'entry',
        'is-quote' => $entry['status']->value === 'quote',
        'is-held' => $entry['status']->value === 'held',
        'is-confirmed' => $entry['status']->value === 'confirmed',
        'is-done' => $entry['status']->value === 'done',
        'is-continued' => $entry['continued'],
        'is-continuing' => $entry['continues'],
    ])
>
    <span class="entry-time">{{ $entry['time'] }}</span>
    <span class="entry-title">{{ $entry['title'] }}</span>
    <span class="sr-only">{{ $entry['space'] }}, {{ $entry['status']->label() }}</span>
</span>
