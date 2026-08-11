<?php

namespace App\Filament\Resources\ReservationComments;

use App\Filament\Resources\ReservationComments\Pages\CreateReservationComment;
use App\Filament\Resources\ReservationComments\Pages\EditReservationComment;
use App\Filament\Resources\ReservationComments\Pages\ListReservationComments;
use App\Models\ReservationComment;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ReservationCommentResource extends Resource
{
    protected static ?string $model = ReservationComment::class;

    protected static ?string $navigationLabel = 'Commentaires';

    protected static ?string $modelLabel = 'Commentaire';

    protected static ?string $pluralModelLabel = 'Commentaires';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string|\UnitEnum|null $navigationGroup = 'Settings';

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('reservation_id')
                    ->label('Bon de commande')
                    ->relationship('reservation', 'purchase_order')
                    ->getOptionLabelFromRecordUsing(fn ($record) => trim(($record->purchase_order ? ($record->purchase_order.' — ') : '').(($record->first_name ?? '').' '.($record->last_name ?? ''))))
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('user_id')
                    ->label('Utilisateur')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Textarea::make('comment')
                    ->required()
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('client_name')
                    ->label('Client')
                    ->state(fn ($record) => trim((($record->reservation?->first_name ?? '').' '.($record->reservation?->last_name ?? ''))))
                    ->sortable()
                    ->searchable(),
                TextColumn::make('reservation.purchase_order')
                    ->label('Bon de commande')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('user.name')
                    ->label('Utilisateur')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make()
                    ->icon('heroicon-o-pencil-square')
                    ->iconButton()
                    ->tooltip('Modifier')
                    ->hidden(fn (ReservationComment $record) => $record->trashed()),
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
            ])
            ->with(['reservation', 'user']);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReservationComments::route('/'),
            'create' => CreateReservationComment::route('/create'),
            'edit' => EditReservationComment::route('/{record}/edit'),
        ];
    }
}
