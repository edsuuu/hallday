<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Space;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Space>
 */
final class SpaceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Salão '.fake()->unique()->numerify('###'),
            'capacity' => 200,
            'base_price_cents' => 250000,
        ];
    }
}
