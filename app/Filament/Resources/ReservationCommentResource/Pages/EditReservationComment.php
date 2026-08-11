<?php

namespace App\Filament\Resources\ReservationCommentResource\Pages;

use App\Filament\Resources\ReservationCommentResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditReservationComment extends EditRecord
{
    protected static string $resource = ReservationCommentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
