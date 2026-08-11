<?php

use App\Models\Shop;
use App\Models\User;
use Filament\Auth\Pages\Login;
use Livewire\Livewire;

/**
 * Parcours de connexion réel au panel. Les autres tests utilisent actingAs et
 * court-circuitent donc le formulaire, qui repose sur Livewire.
 */
it('connecte un commercial depuis le formulaire du panel', function () {
    $user = User::factory()->create([
        'email' => 'commercial@example.re',
        'shop_id' => Shop::factory()->create()->id,
    ]);

    Livewire::test(Login::class)
        ->fillForm([
            'email' => 'commercial@example.re',
            'password' => 'password',
        ])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    $this->assertAuthenticatedAs($user);
});

it('refuse un mot de passe erroné', function () {
    User::factory()->create(['email' => 'commercial@example.re']);

    Livewire::test(Login::class)
        ->fillForm([
            'email' => 'commercial@example.re',
            'password' => 'mauvais',
        ])
        ->call('authenticate')
        ->assertHasFormErrors(['email']);

    $this->assertGuest();
});

it('refuse la connexion d\'un compte sans boutique ni droits admin', function () {
    User::factory()->create([
        'email' => 'orphelin@example.re',
        'shop_id' => null,
    ]);

    Livewire::test(Login::class)
        ->fillForm([
            'email' => 'orphelin@example.re',
            'password' => 'password',
        ])
        ->call('authenticate')
        ->assertHasFormErrors(['email']);

    $this->assertGuest();
});
