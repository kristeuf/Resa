<?php

namespace App\Imports;

use App\Models\Product;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Import du catalogue Navision.
 *
 * La référence est unique en base : une insertion simple échouait dès le second
 * import. On fait donc un upsert par lot, ce qui permet de rejouer un export
 * complet pour rafraîchir prix et stocks.
 */
class ProductsImport implements SkipsEmptyRows, ToCollection, WithChunkReading, WithHeadingRow
{
    /** Références traitées, pour le compte rendu affiché à l'utilisateur. */
    public int $importedCount = 0;

    /** Lignes ignorées faute de référence, avec leur numéro. */
    public array $skippedRows = [];

    public function collection(Collection $rows): void
    {
        $stockColumns = array_keys(Product::STOCK_COLUMNS);
        $payload = [];

        foreach ($rows as $index => $row) {
            $ref = trim((string) ($row['ref'] ?? ''));

            if ($ref === '') {
                // +2 : la ligne d'en-tête et l'indexation à partir de 1.
                $this->skippedRows[] = $index + 2;

                continue;
            }

            $attributes = [
                'ref' => $ref,
                'name' => $this->nullableString($row['name'] ?? null),
                'name2' => $this->nullableString($row['name2'] ?? null),
                'prix_revient' => $this->formatPrice($row['prix_revient'] ?? null),
                'prix_vente' => $this->formatPrice($row['prix_vente'] ?? null),
                'family' => $this->nullableString($row['family'] ?? null),
                'sous_family' => $this->nullableString($row['sous_family'] ?? null),
                'updated_at' => now(),
                'created_at' => now(),
            ];

            foreach ($stockColumns as $column) {
                $attributes[$column] = (int) ($row[$column] ?? 0);
            }

            $payload[] = $attributes;
        }

        if ($payload === []) {
            return;
        }

        // Les colonnes mises à jour excluent created_at : une référence déjà
        // connue conserve sa date d'entrée au catalogue.
        Product::upsert(
            $payload,
            uniqueBy: ['ref'],
            update: array_merge(
                ['name', 'name2', 'prix_revient', 'prix_vente', 'family', 'sous_family', 'updated_at'],
                $stockColumns,
            ),
        );

        $this->importedCount += count($payload);
    }

    /**
     * Les exports Navision utilisent la virgule décimale et des espaces
     * insécables comme séparateur de milliers.
     */
    private function formatPrice(mixed $price): float
    {
        if (blank($price)) {
            return 0.0;
        }

        $normalized = str_replace([' ', "\u{00A0}", ' '], '', (string) $price);
        $normalized = str_replace(',', '.', $normalized);

        return is_numeric($normalized) ? (float) $normalized : 0.0;
    }

    private function nullableString(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }

    public function chunkSize(): int
    {
        return 1000;
    }
}
