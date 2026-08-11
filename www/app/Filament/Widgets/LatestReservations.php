<?php

namespace App\Filament\Widgets;

use App\Models\Reservation;
use Filament\Tables;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

class LatestReservations extends BaseWidget
{
    protected static ?string $heading = 'Dernières réservations';

    protected static ?int $sort = 1; // position dans le dashboard

    protected function getTableQuery(): Builder|Relation|null
    {
        $query = Reservation::query()->latest();

        $user = auth()->user();
        if ($user && !$user->is_admin && $user->shop_id) {
            $query->where('shop_id', $user->shop_id);
        }

        return $query;
    }

    protected function getTableColumns(): array
    {
        return [
            Tables\Columns\TextColumn::make('purchase_order')->label('Bon de commande')->searchable()->prefix('BC-'),
            Tables\Columns\TextColumn::make('full_name')
                ->label('Nom')
                ->getStateUsing(fn (Reservation $record): string => "{$record->first_name} {$record->last_name}")
                ->searchable(['first_name', 'last_name']),
            Tables\Columns\TextColumn::make('product.name')
                ->label('Produit')
                ->searchable()
                // Le produit peut avoir quitté le catalogue (nullOnDelete).
                ->getStateUsing(fn (Reservation $record): string => $record->product?->name ?? '— produit supprimé —')
                ->tooltip(fn (Reservation $record): ?string => $record->product?->name)
                ->limit(50),
            Tables\Columns\TextColumn::make('status')->label('État')->badge()
                ->colors([
                    'warning' => 'A_contacte',
                    'primary' => 'Accompte_valide',
                    'success' => 'Disponible',
                    'danger'  => 'annulee',
                    'info'    => 'livree',
                ])              
                ->formatStateUsing(fn ($state) => [
                        'A_contacte'      => 'À contacter',
                        'Accompte_valide' => 'Accompte validé',
                        'Disponible'      => 'En stock',
                        'annulee'         => 'Commande annulée',
                        'livree'          => 'Commande livrée',
                    ][$state] ?? $state),
            Tables\Columns\TextColumn::make('created_at')
                ->label('Créé')
                ->timezone(fn () => auth()->user()?->timezone ?? 'Indian/Reunion')
                ->since()
                ->dateTimeTooltip(),
            Tables\Columns\TextColumn::make('updated_at')
                ->label('Maj')
                ->timezone(fn () => auth()->user()?->timezone ?? 'Indian/Reunion')
                ->since()
                ->dateTimeTooltip(),
        ];
    }

    public function getColumnSpan(): int|string|array
    {
        return 'full';
    }
}