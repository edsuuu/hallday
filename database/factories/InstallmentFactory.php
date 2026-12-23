<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Installment;
use App\Models\Party;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Installment>
 */
final class InstallmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'party_id' => Party::factory(),
            'number' => 1,
            'due_date' => CarbonImmutable::today(),
            'amount_cents' => 100000,
        ];
    }
}
