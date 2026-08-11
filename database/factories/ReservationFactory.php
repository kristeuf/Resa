<?php

namespace Database\Factories;

use App\Enums\ReservationStatus;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Reservation>
 */
class ReservationFactory extends Factory
{
    public function definition(): array
    {
        $shop = Shop::factory();

        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->numerify('06########'),
            'purchase_order' => fake()->optional()->numerify('#####'),
            'product_id' => Product::factory(),
            'shop_id' => $shop,
            // Le commercial appartient à la même boutique que la réservation.
            'created_by' => fn (array $attributes) => User::factory()->create([
                'shop_id' => $attributes['shop_id'],
            ])->id,
            'status' => fake()->randomElement(ReservationStatus::cases()),
        ];
    }

    public function forShop(Shop $shop): static
    {
        return $this->state(fn (array $attributes) => [
            'shop_id' => $shop->id,
        ]);
    }
}
