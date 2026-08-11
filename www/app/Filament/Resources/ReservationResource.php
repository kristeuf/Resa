<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReservationResource\Pages;
use App\Filament\Resources\ReservationResource\RelationManagers\CommentsRelationManager;
use App\Models\Reservation;
use Filament\Forms;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Components\Wizard\Step;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Actions\Action;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;


class ReservationResource extends Resource
{
    protected static ?string $model = Reservation::class;

    protected static ?string $navigationIcon = 'heroicon-o-queue-list';
    protected static ?string $activeNavigationIcon = 'heroicon-s-queue-list';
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
                        Section::make([
                            Forms\Components\TextInput::make('first_name')
                                ->label('Prénom')
                                //->required()
                                ->maxLength(100),
                            Forms\Components\TextInput::make('last_name')
                                ->label('Nom')
                                ->required()
                                ->maxLength(100)
				->helperText('Pour une société, remplir uniquement le nom'),
                            Forms\Components\TextInput::make('email')
                                ->label('Email')
                                ->email()
                                ->maxLength(191),
                            Forms\Components\TextInput::make('phone')
                                ->label('Téléphone')
                                ->tel()
                                ->required()
                                ->maxLength(50),
                        ])->columnSpan([
                            'md' => 4,
                        ]),

                        Section::make([
                            Forms\Components\TextInput::make('purchase_order')
                                ->label('Bon de commande')
                                ->prefix('BC-')
                                ->maxLength(191),
                            Forms\Components\Select::make('product_id')
                                ->label('Produit demandé')
    ->relationship(
        name: 'product',
        titleAttribute: 'name',
    )
    ->getOptionLabelFromRecordUsing(
        fn ($record) => filled($record->name2)
            ? "{$record->name} - {$record->name2}"
            : $record->name
    )
                                ->searchable(['ref','name', 'name2'])
                                ->required()
                                ->preload(),
                        ])->columnSpan([
                            'md' => 4,
                        ]),
                        Section::make([
                            Forms\Components\Select::make('created_by')
                                ->label('Commercial')
                                ->relationship('creator', 'name', function (\Illuminate\Database\Eloquent\Builder $query) {
                                    $user = auth()->user();
                                    if ($user && !($user->is_admin ?? false) && $user->shop_id) {
                                        $query->where('shop_id', $user->shop_id);
                                    }
                                })
                                ->default(fn () => auth()->id())
                                ->required()
                                ->preload()
                                ->searchable()
                                // ->disabled(fn () => ! (auth()->user()?->is_admin ?? false) && ! (auth()->user()?->is_manager ?? false))
                                ->dehydrated(true),
                            Forms\Components\Select::make('status')
                                ->label('État')
                                ->options([
                                    'A_contacte'      => 'A contacté',
                        	    'client_contacte' => 'Client contacté',
                                    'Accompte_valide' => 'Accompte validé',
                                    'Disponible'      => 'Disponible',
                                    'annulee'         => 'Annulée',
                                    'livree'          => 'Livrée',
                                ])
                                ->default('A_contacte')
                                ->required(),
                        ])->columnSpan([
                            'md' => 4,
                        ]),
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
                    ->getStateUsing(fn(Reservation $record): string => "{$record->first_name} {$record->last_name}")
                    ->searchable(['first_name', 'last_name']),
                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable()->copyable()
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
		    ->sortable()
                    ->searchable(),
                // product_id est en nullOnDelete : sans précaution, la liste
                // entière cassait dès qu'un article quittait le catalogue.
                Tables\Columns\TextColumn::make('product.name')
                    ->label('Produit')
                    ->sortable()
                    ->limit(50)
                    ->tooltip(fn (Reservation $record): ?string => $record->product
                        ? "Ref : {$record->product->ref} - Designation : {$record->product->name}"
                        : null)
                    ->getStateUsing(fn (Reservation $record): string => $record->product
                        ? "{$record->product->ref} - {$record->product->name}"
                        : '— produit supprimé —')
                    // La colonne s'appelle « ref » : « products.SKU » n'existe pas.
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas(
                        'product',
                        fn (Builder $query) => $query
                            ->where('ref', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                    )),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->label('État')
                    ->colors([
                        'warning' => 'A_contacte',
                        'gray' => 'client_contacte',
                        'primary' => 'Accompte_valide',
                        'success' => 'Disponible',
                        'danger'  => 'annulee',
                        'info'    => 'livree',
                    ])
                    ->formatStateUsing(fn($state) => [
                        'A_contacte'      => 'À contacter',
                        'client_contacte' => 'Client contacté',
			'Accompte_valide' => 'Accompte validé',
                        'Disponible'      => 'En stock',
                        'annulee'         => 'Commande annulée',
                        'livree'          => 'Commande livrée',
                    ][$state] ?? $state)
                    ->sortable(),
                Tables\Columns\TextColumn::make('comments_count')
                    ->label('NB Coms')
                    ->counts('comments')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('creator.name')
                    ->label('Enregistré par')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->since()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->since()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
	   ->paginated([25, 50, 100, 'all'])
            ->headerActions([
                Action::make('export_csv')
                    ->label('Exporter CSV')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(function () {
                        $filename = 'reservations_'. now()->format('Y-m-d_His') . '.csv';

                        $query = static::getEloquentQuery()
                            ->with(['product', 'creator'])
                            ->withCount('comments')
                            ->latest();

                        return response()->streamDownload(function () use ($query) {
                            $out = fopen('php://output', 'w');

                            // BOM for Excel (UTF-8)
                            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

                            // Header row (semicolon separated)
                            fputcsv($out, [
                                'Prénom', 'Nom', 'Email', 'Téléphone', 'Bon de commande', 'Produit', 'État', 'NB Coms', 'Enregistré par', 'Créé le', 'Mis à jour le',
                            ], ';');

                            $statusLabels = [
                                'A_contacte'      => 'À contacter',
                                'client_contacte' => 'Client contacté',
                                'Accompte_valide' => 'Accompte validé',
                                'Disponible'      => 'En stock',
                                'annulee'         => 'Commande annulée',
                                'livree'          => 'Commande livrée',
                            ];

                            $query->chunk(1000, function ($rows) use ($out, $statusLabels) {
                                foreach ($rows as $row) {
                                    fputcsv($out, [
                                        $row->first_name,
                                        $row->last_name,
                                        $row->email,
                                        $row->phone,
                                        $row->purchase_order ? ('BC-' . $row->purchase_order) : null,
                                        $row->product?->name,
                                        $statusLabels[$row->status] ?? $row->status,
                                        $row->comments_count,
                                        $row->creator->name,
                                        $row->created_at,
                                        $row->updated_at->timezone(auth()->user()?->timezone ?? 'Indian/Reunion')?->format('Y-m-d H:i:s'),
                                    ], ';');
                                }
                            });

                            fclose($out);
                        }, $filename, [
                            'Content-Type' => 'text/csv; charset=UTF-8',
                        ]);
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('État')
                    ->options([
                        'A_contacte'      => 'A contacté',
			'deja_conacte'    => 'Déjà contacté',
                        'Accompte_valide' => 'Accompte validé',
                        'Disponible'      => 'Disponible',
                        'annulee'         => 'Annulée',
                        'livree'          => 'Livrée',
                    ]),

                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->icon('heroicon-o-pencil-square')
                    ->iconButton()
                    ->tooltip('Modifier')
                    ->hidden(fn(Reservation $record) => $record->trashed()),

                Tables\Actions\DeleteAction::make()
                    ->icon('heroicon-o-trash')
                    ->iconButton()
                    ->color('danger')
                    ->tooltip('Supprimer')
                    ->hidden(fn(Reservation $record) => $record->trashed()),

                Tables\Actions\ForceDeleteAction::make()
                    ->icon('heroicon-o-trash')
                    ->iconButton()
                    ->color('danger')
                    ->tooltip('Supprimer définitivement')
                    ->visible(fn(Reservation $record) => $record->trashed()),

                Tables\Actions\RestoreAction::make()
                    ->icon('heroicon-o-arrow-path')
                    ->iconButton()
                    ->color('success')
                    ->tooltip('Restaurer')
                    ->visible(fn(Reservation $record) => $record->trashed()),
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
        $query = parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);

        $user = auth()->user();

        if ($user && !$user->is_admin && $user->shop_id) {
            $query->where('shop_id', $user->shop_id);
        }

        return $query;
    }

    public static function getRelations(): array
    {
        return [
            CommentsRelationManager::class,
        ];
    }
    public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();
        if ($user && !$user->is_admin && $user->shop_id) {
            return (string) static::getModel()::where('shop_id', $user->shop_id)->count();
        }

        return (string) static::getModel()::count();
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
