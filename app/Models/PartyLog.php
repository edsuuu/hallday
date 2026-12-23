<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['party_id', 'user_id', 'action', 'details'])]
final class PartyLog extends Model
{
    public const null UPDATED_AT = null;

    protected $casts = [
        'details' => 'array',
        'created_at' => 'immutable_datetime',
    ];

    /**
     * @param  array<string, mixed>  $details
     */
    public static function record(Party $party, ?User $user, string $action, array $details = []): void
    {
        self::query()->create([
            'party_id' => $party->id,
            'user_id' => $user?->id,
            'action' => $action,
            'details' => $details,
        ]);
    }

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
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
