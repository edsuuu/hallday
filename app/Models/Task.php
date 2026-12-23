<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\PartyStatus;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read Party $party
 * @property-read User|null $assignee
 * @property-read User|null $finisher
 */
#[Fillable(['party_id', 'title', 'due_date', 'assignee_id', 'done_at', 'done_by'])]
final class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    protected $casts = [
        'due_date' => 'immutable_date',
        'done_at' => 'immutable_datetime',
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
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function finisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'done_by');
    }

    /**
     * Por fazer: não concluída e de festa que não foi cancelada.
     *
     * @param  Builder<Task>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->whereNull('done_at')->whereRelation('party', 'status', '!=', PartyStatus::Cancelled);
    }
}
