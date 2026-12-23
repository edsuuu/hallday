<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Party;
use App\Models\Space;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Party>
 */
final class PartyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'space_id' => Space::factory(),
            'title' => 'Festa '.fake()->unique()->numerify('####'),
            'starts_at' => CarbonImmutable::parse('2027-03-06 18:00'),
            'ends_at' => CarbonImmutable::parse('2027-03-06 23:00'),
            'guests' => 100,
            'created_by' => User::factory(),
        ];
    }
}
