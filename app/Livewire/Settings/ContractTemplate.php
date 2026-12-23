<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Concerns\RunsActions;
use App\Domain\ContractRenderer;
use App\Models\Setting;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;

final class ContractTemplate extends Component
{
    use RunsActions;

    /** Propriedade da tela => chave em settings. */
    private const array KEYS = [
        'companyName' => 'company_name',
        'companyDocument' => 'company_document',
        'companyAddress' => 'company_address',
        'template' => 'contract_template',
    ];

    public string $companyName = '';

    public string $companyDocument = '';

    public string $companyAddress = '';

    public string $template = '';

    public function mount(): void
    {
        /** @var array<string, string|null> $settings */
        $settings = Setting::query()->pluck('value', 'key')->all();

        foreach (self::KEYS as $property => $key) {
            $this->{$property} = $settings[$key] ?? '';
        }

        if ($this->template === '') {
            $this->template = (string) file_get_contents(resource_path('contract-template.txt'));
        }
    }

    public function boot(): void
    {
        Gate::authorize('manage-settings');
    }

    /**
     * @throws ValidationException
     */
    public function save(): void
    {
        $this->validate(
            [
                'companyName' => ['nullable', 'string', 'max:120'],
                'companyDocument' => ['nullable', 'string', 'max:40'],
                'companyAddress' => ['nullable', 'string', 'max:255'],
                'template' => ['required', 'string', 'max:20000', $this->knownPlaceholders(...)],
            ],
            attributes: [
                'companyName' => 'nome do negócio',
                'companyDocument' => 'documento',
                'companyAddress' => 'endereço',
                'template' => 'modelo',
            ],
        );

        $saved = $this->runAction(function (): void {
            DB::transaction(function (): void {
                foreach (self::KEYS as $property => $key) {
                    Setting::query()->updateOrCreate(['key' => $key], ['value' => mb_trim((string) $this->{$property})]);
                }
            });
        });

        if (! $saved) {
            return;
        }

        $this->dispatch('toast', variant: 'success', text: 'Modelo salvo. Vale para os próximos contratos.');
    }

    public function render(): View
    {
        return view('livewire.settings.contract-template', [
            'placeholders' => array_map(fn (string $name): string => '{{'.$name.'}}', ContractRenderer::PLACEHOLDERS),
        ]);
    }

    private function knownPlaceholders(string $attribute, mixed $value, Closure $fail): void
    {
        $unknown = ContractRenderer::unknownPlaceholders(is_string($value) ? $value : '');

        if ($unknown !== []) {
            $fail('Marcador desconhecido: '.implode(', ', $unknown));
        }
    }
}
