<?php

namespace App\Filament\Resources\Reservations\Pages;

use App\Filament\Resources\Reservations\ReservationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListReservations extends ListRecords
{
    protected static string $resource = ReservationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'Tout' => Tab::make()
                ->badge(fn () => ReservationResource::getEloquentQuery()
                    ->count()),

            'A contacté' => Tab::make()
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'A_contacte'))
                ->badge(fn () => ReservationResource::getEloquentQuery()->where('status', 'A_contacte')->count())
                ->badgeColor('warning'),

            'Accompte validé' => Tab::make()
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'Accompte_valide'))
                ->badge(fn () => ReservationResource::getEloquentQuery()->where('status', 'Accompte_valide')->count())
                ->badgeColor('gray'),

            'Disponible' => Tab::make()
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'Disponible'))
                ->badge(fn () => ReservationResource::getEloquentQuery()->where('status', 'Disponible')->count())
                ->badgeColor('success'),

            'Annulée' => Tab::make()
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'annulee'))
                ->badge(fn () => ReservationResource::getEloquentQuery()->where('status', 'annulee')->count())
                ->badgeColor('danger'),

            'Livrée' => Tab::make()
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'livree'))
                ->badge(fn () => ReservationResource::getEloquentQuery()->where('status', 'livree')->count())
                ->badgeColor('info'),
        ];
    }
}
