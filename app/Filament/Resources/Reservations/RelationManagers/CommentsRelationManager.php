<?php

namespace App\Filament\Resources\Reservations\RelationManagers;

use App\Models\ReservationComment;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CommentsRelationManager extends RelationManager
{
    protected static string $relationship = 'comments';

    protected static ?string $title = 'Commentaires';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Textarea::make('comment')
                    ->label('Commentaire')
                    ->autosize()
                    ->minLength(2)
                    ->maxLength(5000)
                    ->required(),
                Hidden::make('user_id')
                    ->default(fn () => auth()->id()),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('comment')
            ->columns([
                TextColumn::make('user.name')
                    ->label('Auteur')
                    ->badge()
                    ->sortable()
                    ->searchable(),
                TextColumn::make('comment')
                    ->label('Commentaire')
                    ->wrap()
                    ->limit(120),
                TextColumn::make('created_at')
                    ->label('Ajouté le')
                    ->since()
                    ->sortable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Ajouter un commentaire')
                    ->mutateDataUsing(function (array $data): array {
                        $data['user_id'] = auth()->id();

                        return $data;
                    })
                    ->modalHeading('Nouveau commentaire'),
            ])
            ->recordActions([
                EditAction::make()
                    ->modalHeading('Modifier le commentaire')
                    ->mutateDataUsing(function (array $data): array {
                        $data['user_id'] = auth()->id();

                        return $data;
                    })
                    ->icon('heroicon-o-pencil-square')
                    ->iconButton()
                    ->tooltip('Modifier')
                    ->hidden(fn (ReservationComment $record) => $record->trashed()),
                DeleteAction::make()
                    ->icon('heroicon-o-trash')
                    ->iconButton()
                    ->color('danger')
                    ->tooltip('Supprimer')
                    ->hidden(fn (ReservationComment $record) => $record->trashed()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}

// --- NOTE ---
// Ajoute ce RelationManager (ou utilise l'inline repeater que je vais configurer) à ton projet si tu préfères l'approche par onglet :
// App/Filament/Resources/ReservationResource/RelationManagers/CommentsRelationManager.php
// Et enregistre-le dans ReservationResource::getRelations().
