<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Reservation;
use App\Models\ReservationComment;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Jeu de données de développement : le réseau réunionnais, un compte par
     * rôle et de quoi éprouver l'isolation par boutique.
     */
    public function run(): void
    {
        $shops = collect([
            'Saint-Denis' => 'SD',
            'Saint-Gilles' => 'SG',
            'Saint-Pierre' => 'SP',
            'Sainte-Suzanne' => 'SZ',
            'Sainte-Clotilde' => 'SC',
        ])->map(fn (string $slug, string $name) => Shop::firstOrCreate(
            ['slug' => $slug],
            ['name' => $name],
        ));

        User::firstOrCreate(
            ['email' => 'admin@example.re'],
            [
                'name' => 'Administrateur',
                'password' => 'password',
                'is_admin' => true,
                'shop_id' => null,
            ],
        );

        $shops->each(function (Shop $shop) {
            User::firstOrCreate(
                ['email' => 'responsable.'.strtolower($shop->slug).'@example.re'],
                [
                    'name' => "Responsable {$shop->name}",
                    'password' => 'password',
                    'is_manager' => true,
                    'shop_id' => $shop->id,
                ],
            );

            User::firstOrCreate(
                ['email' => 'commercial.'.strtolower($shop->slug).'@example.re'],
                [
                    'name' => "Commercial {$shop->name}",
                    'password' => 'password',
                    'shop_id' => $shop->id,
                ],
            );
        });

        if (Product::count() === 0) {
            Product::factory()->count(50)->create();
        }

        if (Reservation::count() === 0) {
            $shops->each(function (Shop $shop) {
                Reservation::factory()
                    ->forShop($shop)
                    ->count(8)
                    ->create([
                        'created_by' => User::where('shop_id', $shop->id)->value('id'),
                        'product_id' => fn () => Product::inRandomOrder()->value('id'),
                    ])
                    ->each(fn (Reservation $reservation) => ReservationComment::factory()
                        ->count(random_int(0, 3))
                        ->create([
                            'reservation_id' => $reservation->id,
                            'user_id' => $reservation->created_by,
                        ]));
            });
        }
    }
}
