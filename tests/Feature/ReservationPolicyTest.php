<?php

use App\Models\Reservation;
use App\Models\Shop;
use App\Models\User;

it('autorise le commercial à supprimer sa propre réservation', function () {
    $shop = Shop::factory()->create();
    $user = User::factory()->create(['shop_id' => $shop->id]);
    $reservation = Reservation::factory()->forShop($shop)->create(['created_by' => $user->id]);

    expect($user->can('delete', $reservation))->toBeTrue();
});

it('interdit à un commercial de supprimer la réservation d\'un collègue', function () {
    $shop = Shop::factory()->create();
    $user = User::factory()->create(['shop_id' => $shop->id]);
    $collegue = User::factory()->create(['shop_id' => $shop->id]);
    $reservation = Reservation::factory()->forShop($shop)->create(['created_by' => $collegue->id]);

    expect($user->can('delete', $reservation))->toBeFalse();
});

it('autorise le responsable à supprimer une réservation de sa boutique', function () {
    $shop = Shop::factory()->create();
    $manager = User::factory()->manager()->create(['shop_id' => $shop->id]);
    $reservation = Reservation::factory()->forShop($shop)->create();

    expect($manager->can('delete', $reservation))->toBeTrue();
});

it('interdit au responsable d\'agir sur une autre boutique', function () {
    $manager = User::factory()->manager()->create(['shop_id' => Shop::factory()->create()->id]);
    $reservation = Reservation::factory()->forShop(Shop::factory()->create())->create();

    expect($manager->can('delete', $reservation))->toBeFalse()
        ->and($manager->can('update', $reservation))->toBeFalse()
        ->and($manager->can('view', $reservation))->toBeFalse();
});

it('autorise l\'administrateur sur toutes les boutiques', function () {
    $admin = User::factory()->admin()->create();
    $reservation = Reservation::factory()->create();

    expect($admin->can('delete', $reservation))->toBeTrue()
        ->and($admin->can('forceDelete', $reservation))->toBeTrue()
        ->and($admin->can('update', $reservation))->toBeTrue();
});

it('réserve la suppression définitive à l\'administrateur', function () {
    $shop = Shop::factory()->create();
    $manager = User::factory()->manager()->create(['shop_id' => $shop->id]);
    $reservation = Reservation::factory()->forShop($shop)->create();

    expect($manager->can('forceDelete', $reservation))->toBeFalse();
});
