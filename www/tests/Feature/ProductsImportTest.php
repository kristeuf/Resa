<?php

use App\Imports\ProductsImport;
use App\Models\Product;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Écrit un CSV temporaire au format des exports Navision et le passe à
 * l'import, pour éprouver la chaîne complète.
 */
function importCsv(array $rows): void
{
    $path = tempnam(sys_get_temp_dir(), 'navision').'.csv';
    $handle = fopen($path, 'w');

    fputcsv($handle, array_keys($rows[0]));
    foreach ($rows as $row) {
        fputcsv($handle, array_values($row));
    }
    fclose($handle);

    Excel::import(new ProductsImport, $path, null, ExcelFormat::CSV);

    unlink($path);
}

it('crée les produits du fichier', function () {
    importCsv([
        ['ref' => '030-1201', 'name' => 'Support TV', 'prix_vente' => '149.90', 'central' => 5],
    ]);

    expect(Product::count())->toBe(1);

    $product = Product::first();
    expect($product->ref)->toBe('030-1201')
        ->and($product->name)->toBe('Support TV')
        ->and((float) $product->prix_vente)->toBe(149.90);
});

/**
 * La référence est unique en base : rejouer un export complet — ce que fait
 * l'exploitation à chaque mise à jour du catalogue — échouait sur la
 * contrainte au lieu de rafraîchir prix et stocks.
 */
it('met à jour une référence déjà connue au lieu de la dupliquer', function () {
    Product::factory()->create(['ref' => '030-1201', 'prix_vente' => 100, 'central' => 1]);

    importCsv([
        ['ref' => '030-1201', 'name' => 'Support TV', 'prix_vente' => '149.90', 'central' => 42],
    ]);

    expect(Product::count())->toBe(1)
        ->and((float) Product::first()->prix_vente)->toBe(149.90)
        ->and(Product::first()->central)->toBe(42);
});

it('supporte de rejouer deux fois le même export', function () {
    $rows = [
        ['ref' => '030-1201', 'name' => 'Support TV', 'prix_vente' => '149.90', 'central' => 5],
        ['ref' => '040-9999', 'name' => 'Lave-linge', 'prix_vente' => '399.00', 'central' => 2],
    ];

    importCsv($rows);
    importCsv($rows);

    expect(Product::count())->toBe(2);
});
