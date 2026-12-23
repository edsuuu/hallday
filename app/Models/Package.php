<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\PackageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'description', 'price_cents', 'per_guest', 'active'])]
final class Package extends Model
{
    /** @use HasFactory<PackageFactory> */
    use HasFactory;

    protected $casts = [
        'price_cents' => 'integer',
        'per_guest' => 'boolean',
        'active' => 'boolean',
    ];
}
