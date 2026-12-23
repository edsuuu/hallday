<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\PartyStatus;
use Database\Factories\PartyFactory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property-read Customer $customer
 * @property-read Space $space
 */
#[Fillable(['customer_id', 'space_id', 'title', 'status', 'starts_at', 'ends_at', 'guests', 'discount_cents', 'quote_valid_until', 'hold_until', 'cancelled_at', 'cancel_reason', 'notes', 'created_by'])]
final class Party extends Model
{
    /** @use HasFactory<PartyFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'quote',
        'discount_cents' => 0,
    ];

    protected $casts = [
        'status' => PartyStatus::class,
        'starts_at' => 'immutable_datetime',
        'ends_at' => 'immutable_datetime',
        'guests' => 'integer',
        'discount_cents' => 'integer',
        'quote_valid_until' => 'immutable_date',
        'hold_until' => 'immutable_date',
        'cancelled_at' => 'immutable_datetime',
    ];

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<Space, $this>
     */
    public function space(): BelongsTo
    {
        return $this->belongsTo(Space::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<PartyItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PartyItem::class)->orderBy('position');
    }

    /**
     * @return HasMany<Occupancy, $this>
     */
    public function occupancies(): HasMany
    {
        return $this->hasMany(Occupancy::class);
    }

    /**
     * @return HasOne<Contract, $this>
     */
    public function contract(): HasOne
    {
        return $this->hasOne(Contract::class);
    }

    /**
     * @return HasMany<Installment, $this>
     */
    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class)->orderBy('due_date')->orderBy('number');
    }

    /**
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class)->orderBy('due_date');
    }

    /**
     * @return HasMany<PartyLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(PartyLog::class)->latest('id');
    }

    public function totalCents(): int
    {
        $total = 0;

        foreach ($this->items as $item) {
            $total += $item->subtotalCents($this->guests);
        }

        return $total - $this->discount_cents;
    }

    /**
     * Toda tela que pergunta "que festas há neste intervalo" usa este scope:
     * buscar pelo dia de início esconde a festa de vários dias.
     *
     * @param  Builder<Party>  $query
     */
    #[Scope]
    protected function overlapping(Builder $query, DateTimeInterface $from, DateTimeInterface $to): void
    {
        $query->where('starts_at', '<', $to)->where('ends_at', '>', $from);
    }
}
