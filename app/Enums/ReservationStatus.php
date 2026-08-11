<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Source unique des états d'une réservation. Les libellés et couleurs étaient
 * auparavant recopiés dans le formulaire, la table, le widget et l'export CSV.
 */
enum ReservationStatus: string implements HasColor, HasLabel
{
    case AContacter = 'A_contacte';
    case AccompteValide = 'Accompte_valide';
    case Disponible = 'Disponible';
    case Annulee = 'annulee';
    case Livree = 'livree';

    public function getLabel(): string
    {
        return match ($this) {
            self::AContacter => 'À contacter',
            self::AccompteValide => 'Acompte validé',
            self::Disponible => 'En stock',
            self::Annulee => 'Commande annulée',
            self::Livree => 'Commande livrée',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::AContacter => 'warning',
            self::AccompteValide => 'primary',
            self::Disponible => 'success',
            self::Annulee => 'danger',
            self::Livree => 'info',
        };
    }

    /**
     * États pour lesquels la réservation ne bouge plus.
     */
    public function isClosed(): bool
    {
        return in_array($this, [self::Annulee, self::Livree], strict: true);
    }

    /**
     * @return array<string, string> valeur => libellé, pour les Select et filtres.
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->getLabel()])
            ->all();
    }
}
