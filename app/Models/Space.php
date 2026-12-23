<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Exceptions\InvalidPeriod;
use App\Domain\SlotRange;
use Database\Factories\SpaceFactory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'capacity', 'base_price_cents', 'active'])]
final class Space extends Model
{
    /** @use HasFactory<SpaceFactory> */
    use HasFactory;

    protected $casts = [
        'capacity' => 'integer',
        'base_price_cents' => 'integer',
        'active' => 'boolean',
    ];

    /**
     * @return HasMany<Party, $this>
     */
    public function parties(): HasMany
    {
        return $this->hasMany(Party::class);
    }

    /**
     * Leitura para o aviso da tela e para a mensagem de conflito. Quem garante a
     * reserva é o índice único de occupancies, nunca esta consulta.
     *
     * @throws InvalidPeriod
     */
    public function conflictingParty(DateTimeInterface $startsAt, DateTimeInterface $endsAt, ?int $exceptPartyId = null): ?Party
    {
        $slots = SlotRange::slots($startsAt, $endsAt);

        return Occupancy::with('party')
            ->where('space_id', $this->id)
            ->whereBetween('slot', [$slots[0], $slots[count($slots) - 1]])
            ->unless(is_null($exceptPartyId), fn (Builder $query): Builder => $query->where('party_id', '!=', $exceptPartyId))
            ->orderBy('slot')
            ->first()
            ?->party;
    }
}
