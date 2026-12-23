<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\InstallmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Date;

/**
 * @property-read Party $party
 * @property-read User|null $payer
 */
#[Fillable(['party_id', 'number', 'due_date', 'amount_cents', 'paid_at', 'payment_method', 'paid_by', 'cancelled_at'])]
final class Installment extends Model
{
    /** @use HasFactory<InstallmentFactory> */
    use HasFactory;

    protected $casts = [
        'number' => 'integer',
        'due_date' => 'immutable_date',
        'amount_cents' => 'integer',
        'paid_at' => 'immutable_datetime',
        'cancelled_at' => 'immutable_datetime',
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
    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function isOverdue(): bool
    {
        return is_null($this->paid_at) && is_null($this->cancelled_at) && $this->due_date->lessThan(Date::today());
    }

    /**
     * Em aberto: nem paga nem cancelada.
     *
     * @param  Builder<Installment>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNull('paid_at')->whereNull('cancelled_at');
    }
}
