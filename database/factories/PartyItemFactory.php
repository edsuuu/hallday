<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Party;
use App\Models\PartyItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PartyItem>
 */
final class PartyItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'party_id' => Party::factory(),
            'description' => 'Locação',
            'unit_price_cents' => 250000,
        ];
    }
}
