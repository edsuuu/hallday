@props([
    'active',
    'heading',
    'subheading' => null,
    'items' => [
        'profile.edit' => 'Profile',
        'security.edit' => 'Security',
        'appearance.edit' => 'Appearance',
    ],
])

<section class="w-full">
    <h1 class="page-title">Minha conta</h1>

    <nav aria-label="Partes da conta" class="tabs mt-6">
        @foreach ($items as $route => $label)
            <a
                href="{{ route($route) }}"
                wire:navigate
                @if ($route === $active) aria-current="true" @endif
                class="tab inline-flex items-center justify-center"
            >{{ __($label) }}</a>
        @endforeach
    </nav>

    <div class="mt-8 max-w-xl">
        <h2 class="section-title">{{ $heading }}</h2>

        @if (filled($subheading))
            <p class="mt-1 text-sm text-ink-2">{{ $subheading }}</p>
        @endif

        <div class="mt-5">
            {{ $slot }}
        </div>
    </div>
</section>
