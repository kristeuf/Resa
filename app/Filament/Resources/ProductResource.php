<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Components\Grid;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Tables\Filters\TernaryFilter;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationLabel = 'Produits';
    protected static ?string $modelLabel = 'Produit';
    protected static ?string $pluralModelLabel = 'Produits';
    protected static ?string $navigationIcon = 'heroicon-o-sparkles';
    protected static ?string $activeNavigationIcon = 'heroicon-s-sparkles';
    protected static ?string $navigationGroup = 'Settings';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Grid::make()
                    ->columns(['default' => 1, 'md' => 12])
                    ->schema([
                        Forms\Components\TextInput::make('ref') 
                            ->label('Référence Navision')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255)
                            ->columnSpan(['md' => 6]),
                        Forms\Components\TextInput::make('name')
                            ->label('Nom')
                            ->required()
                            ->maxLength(255)
                            ->columnSpan(['md' => 6]),
                        Forms\Components\TextInput::make('name2')
                            ->label('Complément de désignation')
                            ->maxLength(255)
                            ->columnSpan(['md' => 12]),
                        Forms\Components\TextInput::make('family')
                            ->label('Famille')
                            ->maxLength(255)
                            ->columnSpan(['md' => 6]),
                        Forms\Components\TextInput::make('sous_family')
                            ->label('Sous-famille')
                            ->maxLength(255)
                            ->columnSpan(['md' => 6]),
                        Forms\Components\TextInput::make('prix_revient')
                            ->label('Prix de revient')
                            ->numeric()
                            ->prefix('€')
                            ->default(0)
                            ->columnSpan(['md' => 6]),
                        Forms\Components\TextInput::make('prix_vente')
                            ->label('Prix de vente')
                            ->numeric()
                            ->prefix('€')
                            ->default(0)
                            ->columnSpan(['md' => 6]),
                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        // Définition centralisée sur le modèle : colonnes, filtres et calcul du
        // stock total dérivent tous de Product::STOCK_COLUMNS.
        $stockColumns = Product::STOCK_COLUMNS;

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('ref')
                    ->label('Réf. Navision')
                    ->weight('bold')
                    ->copyable()
                    ->copyMessage('Référence copiée !')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('name')
                    ->label('Désignation')
                    ->description(fn (Product $record): string => $record->name2 ?? '')
                    ->wrap()
                    ->searchable(['name', 'name2'])
                    ->sortable(),

                Tables\Columns\TextColumn::make('prix_vente')
                    ->label('Prix Vente')
                    ->money('EUR')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('family')
                    ->label('Famille')
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('total_stock')
                    ->label('STOCK TOTAL')
                    ->weight('bold')
                    ->state(fn (Product $record): int => $record->total_stock)
                    ->badge()
                    ->color(fn (int $state): string => match (true) {
                        $state <= 0 => 'danger',
                        $state < 10 => 'warning',
                        default     => 'success',
                    }),

                // --- GÉNÉRATION AUTOMATIQUE DES COLONNES ---
                ...array_map(function ($label, $columnKey) {
                    return Tables\Columns\TextColumn::make($columnKey)
                        ->label($label)
                        ->numeric()
                        ->sortable()
                        ->badge()
                        ->color(fn (int $state): string => match (true) {
                            $state <= 0 => 'danger',
                            $state < 5  => 'warning',
                            default     => 'success',
                        })
                        ->toggleable(isToggledHiddenByDefault: true);
                }, $stockColumns, array_keys($stockColumns)),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Importé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('ref', 'desc')
            ->filters([
                Tables\Filters\TrashedFilter::make(),

                // --- GÉNÉRATION AUTOMATIQUE DES FILTRES ---
                // On boucle sur le même tableau $stockColumns pour créer 12 filtres
                ...array_map(function ($label, $columnKey) {
                    return TernaryFilter::make('status_' . $columnKey) // Nom unique pour le filtre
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
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\ForceDeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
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
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
    
    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }
}