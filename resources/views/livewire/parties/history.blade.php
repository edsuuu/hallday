<div>
    <h2 class="section-title">Histórico</h2>

    <ol class="mt-3 divide-y divide-line sheet">
        @foreach ($entries as $entry)
            <li wire:key="log-{{ $entry['id'] }}" class="flex flex-wrap justify-between gap-2 px-4 py-3 text-sm">
                <span><strong>{{ $entry['label'] }}</strong>, {{ $entry['user'] }}</span>
                <span class="tabular-nums text-ink-2">{{ $entry['at'] }}</span>
                @if ($entry['detail'] !== '')
                    <span class="w-full break-words text-ink-2">{{ $entry['detail'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</div>
