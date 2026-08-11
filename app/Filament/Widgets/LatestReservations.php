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
        return Reservation::query()
            ->with(['product', 'shop'])
            ->visibleTo(auth()->user())
            ->latest();
    }

    protected function getTableColumns(): array
    {
        return [
            Tables\Columns\TextColumn::make('purchase_order')
                ->label('Bon de commande')
                ->prefix('BC-')
                ->searchable(),
            Tables\Columns\TextColumn::make('full_name')
                ->label('Nom')
                ->getStateUsing(fn (Reservation $record): string => $record->full_name)
                ->searchable(['first_name', 'last_name']),

            // product_id est nullOnDelete : la lecture directe plantait sur les
            // réservations dont la référence a été retirée du catalogue.
            Tables\Columns\TextColumn::make('product.name')
                ->label('Produit')
                ->getStateUsing(fn (Reservation $record): string => $record->product?->name ?? '— produit supprimé —')
                ->tooltip(fn (Reservation $record): ?string => $record->product?->name)
                ->limit(50)
                ->searchable(),

            Tables\Columns\TextColumn::make('status')
                ->label('État')
                ->badge(),

            Tables\Columns\TextColumn::make('created_at')
                ->label('Créé')
                ->since()
                ->dateTimeTooltip(),
            Tables\Columns\TextColumn::make('updated_at')
                ->label('Maj')
                ->since()
                ->dateTimeTooltip(),
        ];
    }

    protected function getTableRecordsPerPageSelectOptions(): array
    {
        return [10, 25, 50];
    }

    public function getColumnSpan(): int|string|array
    {
        return 'full';
    }
}
