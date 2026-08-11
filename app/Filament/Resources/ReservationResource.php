<?php

namespace App\Filament\Resources;

use App\Enums\ReservationStatus;
use App\Filament\Resources\ReservationResource\Pages;
use App\Filament\Resources\ReservationResource\RelationManagers\CommentsRelationManager;
use App\Models\Product;
use App\Models\Reservation;
use Filament\Forms;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ReservationResource extends Resource
{
    protected static ?string $model = Reservation::class;

    protected static ?string $navigationIcon = 'heroicon-o-queue-list';

    protected static ?string $activeNavigationIcon = 'heroicon-s-queue-list';

    protected static ?string $navigationLabel = 'Réservations';

    protected static ?string $modelLabel = 'Réservation';

    protected static ?string $pluralModelLabel = 'Réservations';

    protected static ?string $recordTitleAttribute = 'last_name';

    public static function getGloballySearchableAttributes(): array
    {
        return ['first_name', 'last_name', 'email', 'phone', 'purchase_order'];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Grid::make()
                    ->columns([
                        'default' => 1,
                        'md' => 12,
                        'lg' => 12,
                    ])
                    ->schema([
                        Section::make('Client')
                            ->schema([
                                Forms\Components\TextInput::make('first_name')
                                    ->label('Prénom')
                                    ->required()
                                    ->maxLength(100),
                                Forms\Components\TextInput::make('last_name')
                                    ->label('Nom')
                                    ->required()
                                    ->maxLength(100),
                                Forms\Components\TextInput::make('email')
                                    ->label('Email')
                                    ->email()
                                    ->required()
                                    ->maxLength(191),
                                Forms\Components\TextInput::make('phone')
                                    ->label('Téléphone')
                                    ->tel()
                                    ->required()
                                    ->maxLength(50),
                            ])
                            ->columnSpan(['md' => 4]),

                        Section::make('Commande')
                            ->schema([
                                Forms\Components\TextInput::make('purchase_order')
                                    ->label('Bon de commande')
                                    ->prefix('BC-')
                                    ->maxLength(191),
                                Forms\Components\Select::make('product_id')
                                    ->label('Produit demandé')
                                    ->relationship('product', 'name')
                                    ->getOptionLabelFromRecordUsing(fn (Product $record): string => static::productLabel($record))
                                    // Le catalogue dépasse le millier de références :
                                    // recherche côté serveur, pas de preload().
                                    ->searchable(['ref', 'name', 'name2'])
                                    ->required(),
                            ])
                            ->columnSpan(['md' => 4]),

                        Section::make('Suivi')
                            ->schema([
                                Forms\Components\Select::make('created_by')
                                    ->label('Commercial')
                                    ->relationship('creator', 'name', function (Builder $query) {
                                        $user = auth()->user();
                                        if ($user && ! $user->is_admin && $user->shop_id) {
                                            $query->where('shop_id', $user->shop_id);
                                        }
                                    })
                                    ->default(fn () => auth()->id())
                                    ->required()
                                    ->preload()
                                    ->searchable(),

                                // Un administrateur n'a pas de boutique de rattachement :
                                // sans ce champ, la création échouait sur la contrainte
                                // NOT NULL de shop_id.
                                Forms\Components\Select::make('shop_id')
                                    ->label('Boutique')
                                    ->relationship('shop', 'name')
                                    ->default(fn () => auth()->user()?->shop_id)
                                    ->required()
                                    ->preload()
                                    ->searchable()
                                    ->visible(fn (): bool => auth()->user()?->is_admin ?? false)
                                    ->dehydrated(),

                                Forms\Components\Select::make('status')
                                    ->label('État')
                                    ->options(ReservationStatus::class)
                                    ->default(ReservationStatus::AContacter)
                                    ->required(),
                            ])
                            ->columnSpan(['md' => 4]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('full_name')
                    ->label('Nom')
                    ->getStateUsing(fn (Reservation $record): string => $record->full_name)
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(['last_name', 'first_name']),
                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Email copié')
                    ->copyMessageDuration(1500),
                Tables\Columns\TextColumn::make('phone')
                    ->label('Téléphone')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Téléphone copié')
                    ->copyMessageDuration(1500),
                Tables\Columns\TextColumn::make('purchase_order')
                    ->label('Bon de commande')
                    ->prefix('BC-')
                    ->searchable(),

                // Le produit est en nullOnDelete : toute lecture directe de
                // $record->product plantait dès qu'une référence était supprimée.
                Tables\Columns\TextColumn::make('product.name')
                    ->label('Produit')
                    ->sortable()
                    ->getStateUsing(fn (Reservation $record): string => $record->product
                        ? static::productLabel($record->product)
                        : '— produit supprimé —')
                    ->tooltip(fn (Reservation $record): ?string => $record->product?->name)
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas(
                        'product',
                        fn (Builder $query) => $query
                            ->where('ref', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                    ))
                    ->wrap(),

                Tables\Columns\TextColumn::make('status')
                    ->label('État')
                    ->badge()
                    ->sortable(),

                Tables\Columns\TextColumn::make('comments_count')
                    ->label('NB Coms')
                    ->counts('comments')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('shop.name')
                    ->label('Boutique')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: ! (auth()->user()?->is_admin ?? false)),
                Tables\Columns\TextColumn::make('creator.name')
                    ->label('Enregistré par')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Créé')
                    ->since()
                    ->dateTimeTooltip()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Maj')
                    ->since()
                    ->dateTimeTooltip()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->headerActions([
                Action::make('export_csv')
                    ->label('Exporter CSV')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(fn () => static::exportCsv()),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('État')
                    ->multiple()
                    ->options(ReservationStatus::options()),

                Tables\Filters\SelectFilter::make('shop_id')
                    ->label('Boutique')
                    ->relationship('shop', 'name')
                    ->visible(fn (): bool => auth()->user()?->is_admin ?? false),

                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->icon('heroicon-o-pencil-square')
                    ->iconButton()
                    ->tooltip('Modifier')
                    ->hidden(fn (Reservation $record) => $record->trashed()),

                Tables\Actions\DeleteAction::make()
                    ->icon('heroicon-o-trash')
                    ->iconButton()
                    ->color('danger')
                    ->tooltip('Supprimer')
                    ->hidden(fn (Reservation $record) => $record->trashed()),

                Tables\Actions\ForceDeleteAction::make()
                    ->icon('heroicon-o-trash')
                    ->iconButton()
                    ->color('danger')
                    ->tooltip('Supprimer définitivement')
                    ->visible(fn (Reservation $record) => $record->trashed()),

                Tables\Actions\RestoreAction::make()
                    ->icon('heroicon-o-arrow-path')
                    ->iconButton()
                    ->color('success')
                    ->tooltip('Restaurer')
                    ->visible(fn (Reservation $record) => $record->trashed()),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Export CSV en flux : la table peut compter des dizaines de milliers de
     * lignes, rien n'est monté en mémoire.
     */
    protected static function exportCsv(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $filename = 'reservations_'.now()->format('Y-m-d_His').'.csv';

        $query = static::getEloquentQuery()
            ->with(['product', 'creator', 'shop'])
            ->withCount('comments')
            ->latest();

        $timezone = config('app.timezone');

        return response()->streamDownload(function () use ($query, $timezone) {
            $out = fopen('php://output', 'w');

            // BOM UTF-8, sans quoi Excel casse les accents.
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($out, [
                'Prénom', 'Nom', 'Email', 'Téléphone', 'Bon de commande',
                'Référence', 'Produit', 'État', 'NB Coms', 'Boutique',
                'Enregistré par', 'Créé le', 'Mis à jour le',
            ], ';');

            $query->chunk(1000, function ($rows) use ($out, $timezone) {
                foreach ($rows as $row) {
                    fputcsv($out, [
                        $row->first_name,
                        $row->last_name,
                        $row->email,
                        $row->phone,
                        $row->purchase_order ? 'BC-'.$row->purchase_order : null,
                        $row->product?->ref,
                        $row->product?->name,
                        $row->status?->getLabel(),
                        $row->comments_count,
                        $row->shop?->name,
                        $row->creator?->name,
                        $row->created_at?->timezone($timezone)->format('Y-m-d H:i:s'),
                        $row->updated_at?->timezone($timezone)->format('Y-m-d H:i:s'),
                    ], ';');
                }
            });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    protected static function productLabel(Product $product): string
    {
        return trim("{$product->ref} — {$product->name}");
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class])
            // Sans cet eager loading, la table déclenchait une requête par ligne.
            ->with(['product', 'creator', 'shop'])
            ->visibleTo(auth()->user());
    }

    public static function getRelations(): array
    {
        return [
            CommentsRelationManager::class,
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::query()
            ->visibleTo(auth()->user())
            ->count();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListReservations::route('/'),
            'create' => Pages\CreateReservation::route('/create'),
            'edit' => Pages\EditReservation::route('/{record}/edit'),
        ];
    }
}
