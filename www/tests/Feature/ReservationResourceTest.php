<?php

use App\Filament\Resources\ReservationResource\Pages\ListReservations;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\Shop;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->shop = Shop::factory()->create();
    $this->user = User::factory()->create(['shop_id' => $this->shop->id]);
    $this->actingAs($this->user);
});

it('affiche la liste des réservations', function () {
    Reservation::factory()->forShop($this->shop)->count(3)->create();

    Livewire::test(ListReservations::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords(Reservation::all());
});

/**
 * product_id est en nullOnDelete : la colonne « Produit » lit la référence sans
 * précaution, ce qui casse la liste dès qu'un article quitte le catalogue.
 */
it('affiche une réservation dont le produit a été supprimé', function () {
    $product = Product::factory()->create();
    $reservation = Reservation::factory()->forShop($this->shop)->create(['product_id' => $product->id]);

    $product->forceDelete();
    $reservation->refresh();

    Livewire::test(ListReservations::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$reservation]);
});

it('masque les réservations des autres boutiques', function () {
    $sienne = Reservation::factory()->forShop($this->shop)->create();
    $autre = Reservation::factory()->forShop(Shop::factory()->create())->create();

    Livewire::test(ListReservations::class)
        ->assertCanSeeTableRecords([$sienne])
        ->assertCanNotSeeTableRecords([$autre]);
});
