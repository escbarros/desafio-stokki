<?php

namespace Database\Factories;

use App\Models\Carrier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Carrier>
 */
class CarrierFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'cnpj' => fake('pt_BR')->unique()->format('cnpj', [false]),
            'zip_code' => fake()->numerify('########'),
            'state' => fake('pt_BR')->format('stateAbbr'),
            'city' => fake()->city(),
            'neighborhood' => fake()->words(2, true),
            'street' => fake()->streetName(),
            'number' => fake()->buildingNumber(),
            'complement' => null,
        ];
    }
}
