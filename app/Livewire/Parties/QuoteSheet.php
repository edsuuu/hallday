<?php

declare(strict_types=1);

namespace App\Livewire\Parties;

use App\Domain\Money;
use App\Models\Party;
use App\Models\Setting;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class QuoteSheet extends Component
{
    #[Locked]
    public int $partyId;

    public function render(): View
    {
        $party = Party::with(['customer', 'space', 'items'])->findOrFail($this->partyId);
        $lines = [];

        foreach ($party->items as $item) {
            $lines[] = [
                'description' => $item->description,
                'quantity' => $item->per_guest ? $party->guests : $item->quantity,
                'unit' => Money::format($item->unit_price_cents),
                'subtotal' => Money::format($item->subtotalCents($party->guests)),
            ];
        }

        return view('livewire.parties.quote-sheet', [
            'party' => $party,
            'lines' => $lines,
            'period' => sprintf('%s a %s', $party->starts_at->format('d/m/Y H:i'), $party->ends_at->format('d/m/Y H:i')),
            'subtotal' => Money::format($party->totalCents() + $party->discount_cents),
            'discount' => Money::format($party->discount_cents),
            'total' => Money::format($party->totalCents()),
            'validUntil' => $party->quote_valid_until?->format('d/m/Y'),
            'companyName' => Setting::query()->where('key', 'company_name')->value('value') ?: config('app.name'),
            'today' => today()->format('d/m/Y'),
        ]);
    }
}
