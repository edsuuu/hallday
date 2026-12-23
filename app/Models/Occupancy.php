<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read Party $party
 */
#[Fillable(['space_id', 'party_id', 'slot'])]
final class Occupancy extends Model
{
    public $timestamps = false;

    protected $casts = [
        'slot' => 'integer',
    ];

    /**
     * @return BelongsTo<Party, $this>
     */
    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }
}
