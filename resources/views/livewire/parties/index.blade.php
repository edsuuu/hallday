<div class="max-w-6xl">
    <header class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="page-title">Festas</h1>

        <a href="{{ route('parties.create') }}" wire:navigate class="btn btn-primary">Novo orçamento</a>
    </header>

    <div class="mt-6 grid gap-3 sm:grid-cols-[minmax(0,1fr)_14rem]">
        <x-forms.input wire:model.live.debounce.300ms="search" label="Buscar por título ou cliente" type="search" />

        <x-forms.select wire:model.live="status" label="Situação">
            <option value="">Todas</option>
            @foreach ($statuses as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </x-forms.select>
    </div>

    <div class="mt-4 sheet" wire:loading.class="opacity-60">
        @if ($rows === [])
            <p class="blank">Nenhuma festa encontrada.</p>
        @else
            <ul class="divide-y divide-line">
                @foreach ($rows as $row)
                    <li wire:key="party-{{ $row['id'] }}">
                        <a href="{{ route('parties.show', $row['id']) }}" wire:navigate class="grid gap-x-4 gap-y-1 p-4 row-link md:grid-cols-[9rem_minmax(0,1fr)_auto]">
                            <span class="text-sm tabular-nums text-ink-2">{{ $row['when'] }}</span>
                            <span class="min-w-0 break-words">
                                <strong class="block">{{ $row['title'] }}</strong>
                                <span class="block text-sm text-ink-2">{{ $row['customer'] }}, {{ $row['space'] }}</span>
                            </span>
                            <span class="flex items-center justify-between gap-3 md:justify-end">
                                <x-status-badge :status="$row['status']" />
                                <span class="min-w-28 text-end text-sm font-semibold tabular-nums">{{ $row['total'] }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <x-pager :paginator="$parties" />
</div>
