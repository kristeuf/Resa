<?php

use App\Models\Product;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('émet un token sanctum à la connexion', function () {
    $user = User::factory()->create(['email' => 'commercial@example.re']);

    $response = $this->postJson('/api/auth/login', [
        'email' => 'commercial@example.re',
        'password' => 'password',
        'device_name' => 'tests',
    ]);

    $response->assertOk()
        ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'shop_id']]);

    expect($user->tokens()->count())->toBe(1);
});

it('refuse des identifiants invalides', function () {
    User::factory()->create(['email' => 'commercial@example.re']);

    $this->postJson('/api/auth/login', [
        'email' => 'commercial@example.re',
        'password' => 'mauvais',
    ])->assertStatus(422);
});

it('protège les routes produits', function () {
    $this->getJson('/api/products')->assertUnauthorized();
});

it('pagine la liste des produits', function () {
    Sanctum::actingAs(User::factory()->create());
    Product::factory()->count(3)->create();

    $this->getJson('/api/products')
        ->assertOk()
        ->assertJsonStructure(['data', 'current_page', 'total'])
        ->assertJsonPath('total', 3);
});

it('filtre les produits par recherche', function () {
    Sanctum::actingAs(User::factory()->create());
    Product::factory()->create(['ref' => '030-1201', 'name' => 'Support TV']);
    Product::factory()->create(['ref' => '040-9999', 'name' => 'Lave-linge']);

    $this->getJson('/api/products?search=Support')
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.ref', '030-1201');
});

it('valide la création sur les colonnes réelles du catalogue', function () {
    Sanctum::actingAs(User::factory()->create());

    // 'price' et 'description' n'existent pas : seule 'ref' est requise.
    $this->postJson('/api/products', ['name' => 'Sans référence'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('ref');

    $this->postJson('/api/products', [
        'ref' => '050-0001',
        'name' => 'Téléviseur',
        'prix_vente' => 899.99,
    ])->assertCreated();

    expect(Product::where('ref', '050-0001')->exists())->toBeTrue();
});

it('révoque le token courant à la déconnexion', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/auth/logout')->assertOk();
});

it('répond 401 en JSON même sans en-tête Accept', function () {
    // Une requête sans Accept: application/json tentait de rediriger vers une
    // route « login » inexistante, ce qui produisait une 500.
    $this->get('/api/products')->assertUnauthorized();
});
