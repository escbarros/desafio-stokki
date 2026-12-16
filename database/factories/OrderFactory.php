<?php

namespace Database\Factories;

use App\Models\Carrier;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'description' => fake()->sentence(3),
            'customer_id' => Customer::factory(),
            'product_id' => Product::factory(),
            'carrier_id' => Carrier::factory(),
            'quantity' => fake()->numberBetween(1, 10),
            'total' => fn (array $attributes): int => Product::query()->findOrFail($attributes['product_id'])->price * $attributes['quantity'],
        ];
    }
}
