<?php

namespace App\Filament\Resources\ReservationResource\RelationManagers;

use App\Models\ReservationComment;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class CommentsRelationManager extends RelationManager
{
    protected static string $relationship = 'comments';

    protected static ?string $title = 'Commentaires';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Textarea::make('comment')
                    ->label('Commentaire')
                    ->autosize()
                    ->minLength(2)
                    ->maxLength(5000)
                    ->required(),
                Forms\Components\Hidden::make('user_id')
                    ->default(fn () => auth()->id()),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('comment')
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Auteur')
                    ->badge()
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('comment')
                    ->label('Commentaire')
                    ->wrap()
                    ->limit(120),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Ajouté le')
                    ->since()
                    ->sortable(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Ajouter un commentaire')
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['user_id'] = auth()->id();

                        return $data;
                    })
                    ->modalHeading('Nouveau commentaire'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->modalHeading('Modifier le commentaire')
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['user_id'] = auth()->id();

                        return $data;
                    })
                    ->icon('heroicon-o-pencil-square')
                    ->iconButton()
                    ->tooltip('Modifier')
                    ->hidden(fn (ReservationComment $record) => $record->trashed()),
                Tables\Actions\DeleteAction::make()
                    ->icon('heroicon-o-trash')
                    ->iconButton()
                    ->color('danger')
                    ->tooltip('Supprimer')
                    ->hidden(fn (ReservationComment $record) => $record->trashed()),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}

// --- NOTE ---
// Ajoute ce RelationManager (ou utilise l'inline repeater que je vais configurer) à ton projet si tu préfères l'approche par onglet :
// App/Filament/Resources/ReservationResource/RelationManagers/CommentsRelationManager.php
// Et enregistre-le dans ReservationResource::getRelations().
