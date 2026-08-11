<?php

namespace App\Filament\Resources\ReservationComments\Pages;

use App\Filament\Resources\ReservationComments\ReservationCommentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditReservationComment extends EditRecord
{
    protected static string $resource = ReservationCommentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
