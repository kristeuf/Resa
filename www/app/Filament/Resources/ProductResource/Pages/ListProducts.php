<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use App\Imports\ProductsImport;
use Filament\Actions;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Maatwebsite\Excel\Facades\Excel;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('importExcel')
                ->label('Importer Excel')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('success')
                ->form([
                    FileUpload::make('attachment')
                        ->label('Fichier Excel (.xlsx, .xls)')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-excel',
                        ])
                        ->disk('public')          // on travaille avec le disk "public"
                        ->directory('imports-temp')
                        ->required(),
                ])
                ->action(function (array $data) {
                    try {
                        $file = $data['attachment'];

                        // 1. S'assurer qu'on a bien un fichier stocké sur le disk
                        if ($file instanceof TemporaryUploadedFile) {
                            // On stocke explicitement sur le disk "public"
                            $path = $file->store('imports-temp', 'public');
                            // $path = "imports-temp/xxx.xlsx"
                        } else {
                            // Dans certains cas Filament renvoie déjà le chemin relatif
                            $path = $file; // ex: "imports-temp/xxx.xlsx"
                        }

                        // Optionnel : sécurité / debug
                        if (! Storage::disk('public')->exists($path)) {
                            throw new \RuntimeException("Le fichier [$path] n'existe pas sur le disk public.");
                        }

                        // 2. Import avec Laravel Excel en utilisant le disk "public"
                        Excel::import(
                            new ProductsImport(),
                            $path,
                            'public',
                        );

                        Notification::make()
                            ->title('Importation réussie')
                            ->success()
                            ->send();
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Erreur lors de l\'importation')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),

            Actions\CreateAction::make(),
        ];
    }
}
