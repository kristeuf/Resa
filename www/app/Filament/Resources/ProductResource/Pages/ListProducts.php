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
                        $import = new ProductsImport();

                        Excel::import(
                            $import,
                            $path,
                            'public',
                        );

                        $body = "{$import->importedCount} référence(s) créée(s) ou mise(s) à jour.";

                        if ($import->skippedRows !== []) {
                            $skipped = count($import->skippedRows);
                            $lines = implode(', ', array_slice($import->skippedRows, 0, 10));
                            $body .= " {$skipped} ligne(s) ignorée(s) faute de référence (lignes {$lines}"
                                .($skipped > 10 ? '…' : '').').';
                        }

                        Notification::make()
                            ->title('Importation réussie')
                            ->body($body)
                            ->success()
                            ->persistent()
                            ->send();
                    } catch (\Throwable $e) {
                        report($e);

                        Notification::make()
                            ->title('Erreur lors de l\'importation')
                            ->body($e->getMessage())
                            ->danger()
                            ->persistent()
                            ->send();
                    } finally {
                        // Le disk « public » est exposé par lien symbolique :
                        // un export Navision contient les prix de revient et
                        // n'a rien à y faire une fois traité.
                        if (isset($path)) {
                            Storage::disk('public')->delete($path);
                        }
                    }
                }),

            Actions\CreateAction::make(),
        ];
    }
}
