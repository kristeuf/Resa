<?php

namespace App\Filament\Resources\Products;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Product;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationLabel = 'Produits';

    protected static ?string $modelLabel = 'Produit';

    protected static ?string $pluralModelLabel = 'Produits';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-sparkles';

    protected static string|\BackedEnum|null $activeNavigationIcon = 'heroicon-s-sparkles';

    protected static string|\UnitEnum|null $navigationGroup = 'Settings';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make()
                    ->columns(['default' => 1, 'md' => 12])
                    ->schema([
                        TextInput::make('ref')
                            ->label('Référence Navision')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255)
                            ->columnSpan(['md' => 6]),
                        TextInput::make('name')
                            ->label('Nom')
                            ->required()
                            ->maxLength(255)
                            ->columnSpan(['md' => 6]),
                        TextInput::make('name2')
                            ->label('Complément de désignation')
                            ->maxLength(255)
                            ->columnSpan(['md' => 12]),
                        TextInput::make('family')
                            ->label('Famille')
                            ->maxLength(255)
                            ->columnSpan(['md' => 6]),
                        TextInput::make('sous_family')
                            ->label('Sous-famille')
                            ->maxLength(255)
                            ->columnSpan(['md' => 6]),
                        TextInput::make('prix_revient')
                            ->label('Prix de revient')
                            ->numeric()
                            ->prefix('€')
                            ->default(0)
                            ->columnSpan(['md' => 6]),
                        TextInput::make('prix_vente')
                            ->label('Prix de vente')
                            ->numeric()
                            ->prefix('€')
                            ->default(0)
                            ->columnSpan(['md' => 6]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        // Définition centralisée sur le modèle : colonnes, filtres et calcul du
        // stock total dérivent tous de Product::STOCK_COLUMNS.
        $stockColumns = Product::STOCK_COLUMNS;

        return $table
            ->columns([
                TextColumn::make('ref')
                    ->label('Réf. Navision')
                    ->weight('bold')
                    ->copyable()
                    ->copyMessage('Référence copiée !')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->label('Désignation')
                    ->description(fn (Product $record): string => $record->name2 ?? '')
                    ->wrap()
                    ->searchable(['name', 'name2'])
                    ->sortable(),

                TextColumn::make('prix_vente')
                    ->label('Prix Vente')
                    ->money('EUR')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('family')
                    ->label('Famille')
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('total_stock')
                    ->label('STOCK TOTAL')
                    ->weight('bold')
                    ->state(fn (Product $record): int => $record->total_stock)
                    ->badge()
                    ->color(fn (int $state): string => match (true) {
                        $state <= 0 => 'danger',
                        $state < 10 => 'warning',
                        default => 'success',
                    }),

                // --- GÉNÉRATION AUTOMATIQUE DES COLONNES ---
                ...array_map(function ($label, $columnKey) {
                    return TextColumn::make($columnKey)
                        ->label($label)
                        ->numeric()
                        ->sortable()
                        ->badge()
                        ->color(fn (int $state): string => match (true) {
                            $state <= 0 => 'danger',
                            $state < 5 => 'warning',
                            default => 'success',
                        })
                        ->toggleable(isToggledHiddenByDefault: true);
                }, $stockColumns, array_keys($stockColumns)),

                TextColumn::make('created_at')
                    ->label('Importé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('ref', 'desc')
            ->filters([
                TrashedFilter::make(),

                // --- GÉNÉRATION AUTOMATIQUE DES FILTRES ---
                // On boucle sur le même tableau $stockColumns pour créer 12 filtres
                ...array_map(function ($label, $columnKey) {
                    return TernaryFilter::make('status_'.$columnKey) // Nom unique pour le filtre
                        ->label($label) // ex: "Stock Saint-Denis"
                        ->indicator($label) // Ce qui s'affiche quand le filtre est actif
                        ->placeholder('Tout afficher')
                        ->trueLabel('En stock (> 0)')
                        ->falseLabel('Rupture (≤ 0)')
                        ->queries(
                            // On utilise dynamiquement $columnKey (ex: 'mag_sd')
                            true: fn (Builder $query) => $query->where($columnKey, '>', 0),
                            false: fn (Builder $query) => $query->where($columnKey, '<=', 0),
                        );
                }, $stockColumns, array_keys($stockColumns)),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                ForceDeleteAction::make(),
                RestoreAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'edit' => EditProduct::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }
}
