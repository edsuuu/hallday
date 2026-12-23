<?php

declare(strict_types=1);

use App\Models\Occupancy;
use Illuminate\Support\Facades\File;

arch('domínio não conhece o framework')
    ->expect('App\Domain')
    ->not->toUse(['Illuminate', 'Laravel', 'Livewire', 'Carbon', 'App\Models', 'App\Actions']);

arch('só as actions de festa escrevem slots')
    ->expect(Occupancy::class)
    ->toOnlyBeUsedIn(['App\Actions\Parties', 'App\Models', 'App\Console']);

arch('sem função de depuração')->expect(['dd', 'dump', 'ray', 'var_dump'])->not->toBeUsed();

test('dinheiro nunca passa por ponto flutuante', function (): void {
    foreach (File::allFiles(app_path()) as $file) {
        expect(preg_match('/\b(float|double|floatval|doubleval|round|number_format)\b/', $file->getContents()))->toBe(0, $file->getRelativePathname());
    }
});
