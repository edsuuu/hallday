<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Party;
use App\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
final class TaskFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'party_id' => Party::factory(),
            'title' => 'Confirmar o buffet',
            'due_date' => CarbonImmutable::today(),
        ];
    }
}
