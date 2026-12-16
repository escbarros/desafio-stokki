<?php

namespace Database\Factories;

use App\Enums\ExportStatus;
use App\Models\Export;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Export>
 */
class ExportFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'created_from' => null,
            'created_to' => null,
            'customer_id' => null,
            'product_id' => null,
            'carrier_id' => null,
            'data_version' => fake()->numberBetween(1, 1000),
            'status' => ExportStatus::Pending,
        ];
    }

    public function processing(): static
    {
        return $this->state(fn (): array => [
            'status' => ExportStatus::Processing,
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (): array => [
            'status' => ExportStatus::Completed,
            's3_key' => 'exports/'.fake()->uuid().'.csv',
            'rows_count' => fake()->numberBetween(0, 1000),
            'finished_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (): array => [
            'status' => ExportStatus::Failed,
            'error_message' => fake()->sentence(),
            'finished_at' => now(),
        ]);
    }
}
