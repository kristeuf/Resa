<?php

use App\Filament\Pages\ImportProducts;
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
 * product_id est en nullOnDelete : avant correction, la table levait une erreur
 * fatale dès qu'une référence était retirée du catalogue.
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

it('exporte les réservations en CSV', function () {
    Reservation::factory()->forShop($this->shop)->create(['first_name' => 'Marie', 'last_name' => 'Payet']);

    Livewire::test(ListReservations::class)
        ->callTableAction('export_csv')
        ->assertSuccessful();
});

it('réserve la page d\'import aux administrateurs', function () {
    expect(ImportProducts::canAccess())->toBeFalse();

    $this->actingAs(User::factory()->admin()->create());

    expect(ImportProducts::canAccess())->toBeTrue();

    Livewire::test(ImportProducts::class)->assertSuccessful();
});
