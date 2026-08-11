<?php

use App\Enums\ReservationStatus;
use App\Filament\Resources\Reservations\Pages\CreateReservation;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\Shop;
use App\Models\User;
use Livewire\Livewire;

/**
 * Parcours métier principal : l'enregistrement d'une demande client depuis le
 * formulaire du panel, schémas Filament et Livewire compris.
 */
beforeEach(function () {
    $this->shop = Shop::factory()->create();
    $this->user = User::factory()->create(['shop_id' => $this->shop->id]);
    $this->product = Product::factory()->create(['ref' => '030-1201', 'name' => 'Support TV']);
    $this->actingAs($this->user);
});

it('enregistre une réservation depuis le formulaire', function () {
    Livewire::test(CreateReservation::class)
        ->fillForm([
            'first_name' => 'Marie',
            'last_name' => 'Payet',
            'email' => 'marie@example.re',
            'phone' => '0692000000',
            'purchase_order' => '12345',
            'product_id' => $this->product->id,
            'created_by' => $this->user->id,
            'status' => ReservationStatus::AContacter->value,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $reservation = Reservation::firstWhere('email', 'marie@example.re');

    expect($reservation)->not->toBeNull()
        ->and($reservation->shop_id)->toBe($this->shop->id)
        ->and($reservation->status)->toBe(ReservationStatus::AContacter)
        ->and($reservation->product_id)->toBe($this->product->id);
});

it('exige les coordonnées du client', function () {
    Livewire::test(CreateReservation::class)
        ->fillForm([
            'first_name' => null,
            'last_name' => null,
            'email' => null,
            'phone' => null,
            'product_id' => null,
        ])
        ->call('create')
        ->assertHasFormErrors(['first_name', 'last_name', 'email', 'phone', 'product_id']);

    expect(Reservation::count())->toBe(0);
});

it('rejette une adresse email mal formée', function () {
    Livewire::test(CreateReservation::class)
        ->fillForm([
            'first_name' => 'Marie',
            'last_name' => 'Payet',
            'email' => 'pas-une-adresse',
            'phone' => '0692000000',
            'product_id' => $this->product->id,
        ])
        ->call('create')
        ->assertHasFormErrors(['email']);
});
