<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\TaskTemplateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'days_before', 'active'])]
final class TaskTemplate extends Model
{
    /** @use HasFactory<TaskTemplateFactory> */
    use HasFactory;

    protected $casts = [
        'days_before' => 'integer',
        'active' => 'boolean',
    ];
}
