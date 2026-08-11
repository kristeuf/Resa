<?php

namespace App\Filament\Pages;

use App\Imports\ProductsImport;
use App\Models\Product;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

/**
 * Import du catalogue Navision depuis un fichier Excel ou CSV.
 *
 * Remplace l'ancien composant Livewire, dont la vue n'existait pas et qui
 * n'était accessible par aucune route.
 */
class ImportProducts extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-up-tray';

    protected static ?string $navigationLabel = 'Import produits';

    protected static string|\UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $title = 'Import du catalogue Navision';

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.pages.import-products';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('create', Product::class) ?? false;
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                FileUpload::make('file')
                    ->label('Fichier Navision')
                    ->helperText('Formats acceptés : .xlsx, .xls, .csv — 20 Mo maximum. La première ligne doit contenir les en-têtes (ref, name, prix_vente, central…).')
                    ->acceptedFileTypes([
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'application/vnd.ms-excel',
                        'text/csv',
                        'text/plain',
                    ])
                    ->maxSize(20480)
                    ->disk('local')
                    ->directory('imports-temp')
                    ->required(),
            ])
            ->statePath('data');
    }

    public function import(): void
    {
        $path = $this->form->getState()['file'] ?? null;

        if (blank($path)) {
            return;
        }

        $import = new ProductsImport;

        try {
            Excel::import($import, $path, 'local');
        } catch (Throwable $exception) {
            report($exception);

            Notification::make()
                ->title("L'import a échoué")
                ->body($exception->getMessage())
                ->danger()
                ->persistent()
                ->send();

            return;
        } finally {
            // Le fichier contient des données commerciales : on ne le laisse
            // pas traîner sur le disque une fois traité.
            Storage::disk('local')->delete($path);
        }

        $body = "{$import->importedCount} référence(s) créée(s) ou mise(s) à jour.";

        if ($import->skippedRows !== []) {
            $skipped = count($import->skippedRows);
            $lines = implode(', ', array_slice($import->skippedRows, 0, 10));
            $body .= " {$skipped} ligne(s) ignorée(s) faute de référence (lignes {$lines}".
                ($skipped > 10 ? '…' : '').').';
        }

        Notification::make()
            ->title('Import terminé')
            ->body($body)
            ->success()
            ->persistent()
            ->send();

        $this->form->fill();
    }
}
