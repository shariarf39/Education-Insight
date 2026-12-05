<?php

namespace App\Filament\Resources\PostResource\RelationManagers;

use AmidEsfahani\FilamentTinyEditor\TinyEditor;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class LiveUpdatesRelationManager extends RelationManager
{
    protected static string $relationship = 'liveUpdates';

    protected static ?string $title = 'Live blog updates';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return __('Live blog updates');
    }

    protected static ?string $icon = 'heroicon-o-signal';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return (bool) $ownerRecord->is_live;
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title')->maxLength(255),
            TinyEditor::make('body')->profile('simple')->required()->columnSpanFull(),
            Forms\Components\Toggle::make('is_pinned')->label('Pin to top'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->description(__('Entries appear on the article page and auto-refresh for readers every 30 seconds.'))
            ->columns([
                Tables\Columns\IconColumn::make('is_pinned')->boolean()->label('Pinned'),
                Tables\Columns\TextColumn::make('created_at')->formatStateUsing(fn ($state) => \App\Support\Bangla::short($state)),
                Tables\Columns\TextColumn::make('title')->limit(40),
                Tables\Columns\TextColumn::make('body')->html()->limit(80),
                Tables\Columns\TextColumn::make('user.name')->label('By'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()->label('Add update')->mutateFormDataUsing(fn (array $data) => [...$data, 'user_id' => auth()->id()]),
            ])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }
}
