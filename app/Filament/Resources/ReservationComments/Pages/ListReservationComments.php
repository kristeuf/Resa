<?php

namespace App\Filament\Resources\ReservationComments\Pages;

use App\Filament\Resources\ReservationComments\ReservationCommentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListReservationComments extends ListRecords
{
    protected static string $resource = ReservationCommentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
