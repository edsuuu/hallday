<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['party_id', 'body', 'total_cents', 'installments_hash', 'generated_at', 'generated_by', 'signed_at', 'signed_note'])]
final class Contract extends Model
{
    protected $casts = [
        'total_cents' => 'integer',
        'generated_at' => 'immutable_datetime',
        'signed_at' => 'immutable_datetime',
    ];

    /**
     * @return BelongsTo<Party, $this>
     */
    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}
