<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Imports\ProductsImport;
use Exception;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Maatwebsite\Excel\Facades\Excel;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Le bouton d'importation
            Action::make('importExcel')
                ->label('Importer Excel')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('success')
                ->schema([
                    FileUpload::make('attachment')
                        ->label('Fichier Excel (.xlsx, .xls)')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-excel',
                        ])
                        ->disk('public')              // 👈 très important
                        ->directory('imports-temp')   // => storage/app/public/imports-temp/...
                        ->required(),
                    // pas besoin de ->storeFiles(true) ici dans ton cas
                ])
                ->action(function (array $data) {
                    // Récupérer le chemin du fichier uploadé
                    $file_path = storage_path('app/public/'.$data['attachment']);

                    // Lancer l'import
                    try {
                        Excel::import(
                            new ProductsImport,
                            $data['attachment'], // chemin relatif
                            'public',            // 👈 on lui dit d'utiliser le disk "public"
                        );
                        Notification::make()
                            ->title('Importation réussie')
                            ->success()
                            ->send();
                    } catch (Exception $e) {
                        Notification::make()
                            ->title('Erreur lors de l\'importation')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),

            // Le bouton de création standard
            CreateAction::make(),
        ];
    }
}
