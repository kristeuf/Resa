<?php

namespace App\Filament\Resources\ReservationCommentResource\Pages;

use App\Filament\Resources\ReservationCommentResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListReservationComments extends ListRecords
{
    protected static string $resource = ReservationCommentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
