<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => mb_substr(fake()->sentence(3), 0, 100),
            'description' => fake()->optional()->sentence(6),
            'price_cents' => fake()->numberBetween(1, 100000000),
        ];
    }

    public function priced(int $priceCents): static
    {
        return $this->state(fn () => [
            'price_cents' => $priceCents,
        ]);
    }
}
