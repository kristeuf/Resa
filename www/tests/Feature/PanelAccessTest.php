<?php

use App\Models\Shop;
use App\Models\User;

it('refuse le panel à un compte sans boutique ni droits admin', function () {
    $orphelin = User::factory()->create(['shop_id' => null]);

    $this->actingAs($orphelin)
        ->get('/admin')
        ->assertForbidden();
});

it('ouvre le panel à un commercial rattaché à une boutique', function () {
    $user = User::factory()->create(['shop_id' => Shop::factory()->create()->id]);

    $this->actingAs($user)
        ->get('/admin')
        ->assertSuccessful();
});

it('ouvre le panel à un administrateur sans boutique', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get('/admin')
        ->assertSuccessful();
});

it('redirige les visiteurs vers la connexion', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});
