<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Colonnes de stock, dans l'ordre d'affichage. Sert aussi bien au calcul du
     * stock total qu'à la génération des colonnes et filtres du tableau.
     *
     * @var array<string, string>
     */
    public const STOCK_COLUMNS = [
        'central' => 'Stock Central',
        'stock_pro' => 'Stock Pro',
        'mag_sd' => 'Stock Saint-Denis',
        'mag_sg' => 'Stock Saint-Gilles',
        'mag_sp' => 'Stock Saint-Pierre',
        'mag_sz' => 'Stock Sainte-Suzanne',
        'mag_sc' => 'Stock Sainte-Clotilde',
        'mt_sd' => 'SAV SD',
        'mt_sg' => 'SAV SG',
        'mt_sp' => 'SAV SP',
        'mt_sz' => 'SAV SZ',
        'sav_ff' => 'SAV FF',
    ];

    protected $fillable = [
        'ref', 'name', 'name2',
        'prix_revient', 'prix_vente',
        'family', 'sous_family',
        'central', 'stock_pro',
        'mag_sd', 'mag_sg', 'mag_sp', 'mag_sz', 'mag_sc',
        'mt_sd', 'mt_sg', 'mt_sp', 'mt_sz', 'sav_ff',
    ];

    protected function casts(): array
    {
        return [
            'prix_revient' => 'decimal:2',
            'prix_vente' => 'decimal:2',
        ];
    }

    /**
     * Somme de tous les emplacements de stock.
     */
    protected function totalStock(): Attribute
    {
        return Attribute::get(
            fn (): int => collect(array_keys(self::STOCK_COLUMNS))
                ->sum(fn (string $column) => (int) $this->{$column})
        );
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }
}
