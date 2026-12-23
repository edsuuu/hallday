<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\PartyItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['party_id', 'description', 'quantity', 'unit_price_cents', 'per_guest', 'position'])]
final class PartyItem extends Model
{
    /** @use HasFactory<PartyItemFactory> */
    use HasFactory;

    protected $casts = [
        'quantity' => 'integer',
        'unit_price_cents' => 'integer',
        'per_guest' => 'boolean',
        'position' => 'integer',
    ];

    /**
     * @return BelongsTo<Party, $this>
     */
    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    public function subtotalCents(int $guests): int
    {
        return ($this->per_guest ? $guests : $this->quantity) * $this->unit_price_cents;
    }
}
