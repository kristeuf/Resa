<?php

use App\Models\Reservation;
use App\Models\Shop;
use App\Models\User;

/**
 * Le formulaire du panel a évolué sans que le schéma de la table suive. Ces
 * tests verrouillent les deux écarts constatés en production.
 */
beforeEach(function () {
    $this->shop = Shop::factory()->create();
    $this->user = User::factory()->create(['shop_id' => $this->shop->id]);
});

/**
 * Le formulaire propose « Client contacté » et la liste en fait un onglet,
 * mais la contrainte de la colonne status refusait la valeur.
 */
it('accepte le statut client_contacte proposé par le formulaire', function () {
    $reservation = Reservation::factory()->forShop($this->shop)->create([
        'status' => 'client_contacte',
    ]);

    expect($reservation->fresh()->status)->toBe('client_contacte');
});

it('accepte tous les statuts proposés par le formulaire', function (string $status) {
    $reservation = Reservation::factory()->forShop($this->shop)->create([
        'status' => $status,
    ]);

    expect($reservation->fresh()->status)->toBe($status);
})->with([
    'A_contacte',
    'client_contacte',
    'Accompte_valide',
    'Disponible',
    'annulee',
    'livree',
]);

/**
 * « Pour une société, remplir uniquement le nom » : le formulaire n'exige plus
 * le prénom ni l'email, mais les colonnes étaient NOT NULL.
 */
it('enregistre un client professionnel sans prénom ni email', function () {
    $reservation = Reservation::factory()
        ->forShop($this->shop)
        ->company()
        ->create(['last_name' => 'SARL Péi Distribution']);

    expect($reservation->fresh())
        ->first_name->toBeNull()
        ->email->toBeNull()
        ->last_name->toBe('SARL Péi Distribution');
});

it('conserve le nom obligatoire', function () {
    expect(fn () => Reservation::factory()->forShop($this->shop)->create(['last_name' => null]))
        ->toThrow(Illuminate\Database\QueryException::class);
});
