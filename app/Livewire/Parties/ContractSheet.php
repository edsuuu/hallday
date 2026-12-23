<?php

declare(strict_types=1);

namespace App\Livewire\Parties;

use App\Actions\Contracts\GenerateContract;
use App\Domain\PartyStatus;
use App\Models\Party;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class ContractSheet extends Component
{
    #[Locked]
    public int $partyId;

    public function render(GenerateContract $generateContract): View
    {
        $party = Party::with(['customer', 'space', 'items', 'installments', 'contract'])->findOrFail($this->partyId);
        $contract = $party->contract;

        return view('livewire.parties.contract-sheet', [
            'partyUrl' => route('parties.show', ['party' => $party->id, 'aba' => 'contract']),
            'body' => $contract?->body,
            'outdated' => $party->status === PartyStatus::Held
                && ! is_null($contract)
                && is_null($contract->signed_at)
                && $generateContract->isOutdated($party, $contract),
        ]);
    }
}
