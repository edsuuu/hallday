@props(['entry', 'withSpace' => true])

<a
    href="{{ route('parties.show', $entry['id']) }}"
    wire:navigate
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
    <span class="entry-time">{{ $entry['time'] }} {{ $entry['until'] }}</span>
    <span class="entry-title">{{ $entry['title'] }}</span>
    @if ($withSpace)
        <span class="block">{{ $entry['space'] }}</span>
    @endif
    <span class="block font-semibold">{{ $entry['status']->label() }}</span>
</a>
