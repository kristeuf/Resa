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
 * La référence est unique en base : l'insertion simple échouait dès qu'un
 * export était rejoué, ce que fait pourtant l'exploitation à chaque mise à
 * jour du catalogue. On passe donc par un upsert, qui rafraîchit prix et
 * stocks des références connues et crée les nouvelles.
 */
class ProductsImport implements SkipsEmptyRows, ToCollection, WithChunkReading, WithHeadingRow
{
    /** Références créées ou mises à jour, pour le compte rendu. */
    public int $importedCount = 0;

    /** Numéros des lignes ignorées faute de référence. */
    public array $skippedRows = [];

    /**
     * Emplacements de stock, dans l'ordre du fichier Navision.
     */
    public const STOCK_COLUMNS = [
        'central', 'stock_pro',
        'mag_sd', 'mag_sg', 'mag_sp', 'mag_sz', 'mag_sc',
        'mt_sd', 'mt_sg', 'mt_sp', 'mt_sz', 'sav_ff',
    ];

    public function collection(Collection $rows): void
    {
        $payload = [];

        foreach ($rows as $index => $row) {
            $ref = trim((string) ($row['ref'] ?? ''));

            if ($ref === '') {
                // +2 : la ligne d'en-tête, et l'indexation à partir de 1.
                $this->skippedRows[] = $index + 2;

                continue;
            }

            // Toutes les colonnes sont facultatives sauf la référence : un
            // export partiel ne doit pas interrompre l'import.
            $attributes = [
                'ref' => $ref,
                'name' => $this->nullableString($row['name'] ?? null),
                'name2' => $this->nullableString($row['name2'] ?? null),
                'prix_revient' => $this->formatPrice($row['prix_revient'] ?? null),
                'prix_vente' => $this->formatPrice($row['prix_vente'] ?? null),
                'family' => $this->nullableString($row['family'] ?? null),
                'sous_family' => $this->nullableString($row['sous_family'] ?? null),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            foreach (self::STOCK_COLUMNS as $column) {
                $attributes[$column] = (int) ($row[$column] ?? 0);
            }

            $payload[] = $attributes;
        }

        if ($payload === []) {
            return;
        }

        // created_at est volontairement exclu de la mise à jour : une
        // référence déjà connue garde sa date d'entrée au catalogue.
        Product::upsert(
            $payload,
            uniqueBy: ['ref'],
            update: array_merge(
                ['name', 'name2', 'prix_revient', 'prix_vente', 'family', 'sous_family', 'updated_at'],
                self::STOCK_COLUMNS,
            ),
        );

        $this->importedCount += count($payload);
    }

    /**
     * Les exports Navision utilisent la virgule décimale, et parfois un espace
     * insécable comme séparateur de milliers.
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
