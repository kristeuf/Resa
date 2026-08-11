<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ref' => fake()->unique()->numerify('###-####'),
            'name' => fake()->words(3, true),
            'name2' => fake()->optional()->words(2, true),
            'prix_revient' => fake()->randomFloat(2, 10, 500),
            'prix_vente' => fake()->randomFloat(2, 20, 1000),
            'family' => fake()->randomElement(['TV', 'ELECTROMENAGER', 'INFORMATIQUE']),
            'sous_family' => fake()->optional()->word(),
            'central' => fake()->numberBetween(0, 50),
        ];
    }

    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes) => array_fill_keys(
            array_keys(\App\Models\Product::STOCK_COLUMNS),
            0,
        ));
    }
}
