<?php

use App\Imports\ProductsImport;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Construit les lignes telles que Laravel Excel les fournit après WithHeadingRow.
 */
function importRows(array $rows): Collection
{
    return collect($rows)->map(fn (array $row) => collect($row));
}

it('crée les produits à partir des lignes du fichier', function () {
    $import = new ProductsImport;

    $import->collection(importRows([
        ['ref' => '030-1201', 'name' => 'Support TV', 'prix_vente' => '149,90', 'central' => 5],
    ]));

    expect(Product::count())->toBe(1);

    $product = Product::first();
    expect($product->ref)->toBe('030-1201')
        ->and($product->name)->toBe('Support TV')
        ->and((float) $product->prix_vente)->toBe(149.90)
        ->and($product->central)->toBe(5);
});

it('met à jour une référence déjà connue au lieu de la dupliquer', function () {
    Product::factory()->create(['ref' => '030-1201', 'prix_vente' => 100, 'central' => 1]);

    $import = new ProductsImport;
    $import->collection(importRows([
        ['ref' => '030-1201', 'name' => 'Support TV', 'prix_vente' => '149,90', 'central' => 42],
    ]));

    expect(Product::count())->toBe(1)
        ->and((float) Product::first()->prix_vente)->toBe(149.90)
        ->and(Product::first()->central)->toBe(42);
});

it('ignore les lignes sans référence et les signale', function () {
    $import = new ProductsImport;

    $import->collection(importRows([
        ['ref' => '030-1201', 'name' => 'Support TV'],
        ['ref' => '', 'name' => 'Ligne vide'],
        ['ref' => '030-1202', 'name' => 'Autre'],
    ]));

    expect(Product::count())->toBe(2)
        ->and($import->importedCount)->toBe(2)
        ->and($import->skippedRows)->toBe([3]);
});

it('normalise les prix au format français', function () {
    $import = new ProductsImport;

    $import->collection(importRows([
        ['ref' => 'A', 'prix_vente' => '1 234,56'],
        ['ref' => 'B', 'prix_vente' => ''],
        ['ref' => 'C', 'prix_vente' => 'n/a'],
    ]));

    expect((float) Product::where('ref', 'A')->first()->prix_vente)->toBe(1234.56)
        ->and((float) Product::where('ref', 'B')->first()->prix_vente)->toBe(0.0)
        ->and((float) Product::where('ref', 'C')->first()->prix_vente)->toBe(0.0);
});
