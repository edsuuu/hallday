<?php

declare(strict_types=1);

namespace App\Livewire\Parties;

use App\Domain\Money;
use App\Domain\PartyStatus;
use App\Models\Party;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

final class Index extends Component
{
    use WithPagination;

    #[Url(as: 'busca')]
    public string $search = '';

    #[Url(as: 'situacao')]
    public string $status = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        // ponytail: LIKE do SQLite só ignora maiúsculas em letras sem acento; coluna normalizada se incomodar.
        $term = '%'.mb_trim($this->search).'%';
        $status = PartyStatus::tryFrom($this->status);

        $parties = Party::with(['customer', 'space', 'items'])
            ->when(mb_trim($this->search) !== '', fn (Builder $query): Builder => $query->where(
                fn (Builder $inner): Builder => $inner
                    ->whereLike('title', $term)
                    ->orWhereHas('customer', fn (Builder $customer): Builder => $customer->whereLike('name', $term)),
            ))
            ->unless(is_null($status), fn (Builder $query): Builder => $query->where('status', $status))
            ->latest('starts_at')
            ->latest('id')
            ->paginate(20);

        $rows = [];

        foreach ($parties as $party) {
            $rows[] = [
                'id' => $party->id,
                'title' => $party->title,
                'customer' => $party->customer->name,
                'space' => $party->space->name,
                'when' => $party->starts_at->format('d/m/Y H:i'),
                'status' => $party->status,
                'total' => Money::format($party->totalCents()),
            ];
        }

        $statuses = [];

        foreach (PartyStatus::cases() as $case) {
            $statuses[$case->value] = $case->label();
        }

        return view('livewire.parties.index', [
            'parties' => $parties,
            'rows' => $rows,
            'statuses' => $statuses,
        ]);
    }
}
