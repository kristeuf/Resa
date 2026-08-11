<?php

use App\Models\Product;
use App\Models\Reservation;
use App\Models\Shop;
use App\Models\User;

it('limite les réservations à la boutique de l\'utilisateur', function () {
    $shop = Shop::factory()->create();
    $autreShop = Shop::factory()->create();

    Reservation::factory()->forShop($shop)->count(3)->create();
    Reservation::factory()->forShop($autreShop)->count(2)->create();

    $user = User::factory()->create(['shop_id' => $shop->id]);

    expect(Reservation::query()->visibleTo($user)->count())->toBe(3);
});

it('laisse l\'administrateur voir tout le réseau', function () {
    Reservation::factory()->count(4)->create();

    $admin = User::factory()->admin()->create();

    expect(Reservation::query()->visibleTo($admin)->count())->toBe(4);
});

it('rattache la réservation à la boutique du créateur', function () {
    $shop = Shop::factory()->create();
    $user = User::factory()->create(['shop_id' => $shop->id]);

    $this->actingAs($user);

    $reservation = Reservation::create([
        'first_name' => 'Marie',
        'last_name' => 'Payet',
        'email' => 'marie@example.re',
        'phone' => '0692000000',
        'product_id' => Product::factory()->create()->id,
    ]);

    expect($reservation->shop_id)->toBe($shop->id)
        ->and($reservation->created_by)->toBe($user->id);
});

it('expose le nom complet du client', function () {
    $reservation = Reservation::factory()->make([
        'first_name' => 'Jean',
        'last_name' => 'Hoarau',
    ]);

    expect($reservation->full_name)->toBe('Jean Hoarau');
});
