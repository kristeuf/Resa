<?php

namespace App\Imports;

use App\Models\Product;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ProductsImport implements ToModel, WithBatchInserts, WithChunkReading, WithHeadingRow
{
    /**
    * Mapping des données
    */
    public function model(array $row)
    {
        // On retourne l'instance du modèle
        // Si vous voulez mettre à jour les produits existants au lieu de créer des erreurs,
        // on peut utiliser updateOrCreate, mais pour la vitesse pure, voici l'insertion simple :
        
        return new Product([
            'ref'           => $row['ref'],
            'name'          => $row['name'],
            'name2'         => $row['name2'],
            
            // Gestion des virgules potentielles ou cellules vides
            'prix_revient'  => $this->formatPrice($row['prix_revient']),
            'prix_vente'    => $this->formatPrice($row['prix_vente']),
            
            'family'        => $row['family'],
            'sous_family'   => $row['sous_family'],
            
            // Stocks
            'central'       => $row['central'] ?? 0,
            'mag_sd'        => $row['mag_sd'] ?? 0,
            'mag_sg'        => $row['mag_sg'] ?? 0,
            'mag_sp'        => $row['mag_sp'] ?? 0,
            'mag_sz'        => $row['mag_sz'] ?? 0,
            'mag_sc'        => $row['mag_sc'] ?? 0,
            'mt_sd'         => $row['mt_sd'] ?? 0,
            'mt_sg'         => $row['mt_sg'] ?? 0,
            'mt_sp'         => $row['mt_sp'] ?? 0,
            'mt_sz'         => $row['mt_sz'] ?? 0,
            'sav_ff'        => $row['sav_ff'] ?? 0,
            'stock_pro'     => $row['stock_pro'] ?? 0,
        ]);
    }

    /**
    * Helper pour nettoyer les prix (ex: remplacer ',' par '.')
    */
    private function formatPrice($price)
    {
        if (!$price) return 0;
        // Remplace virgule par point si nécessaire
        return str_replace(',', '.', $price);
    }

    public function batchSize(): int
    {
        return 1000;
    }

    public function chunkSize(): int
    {
        return 1000;
    }
}