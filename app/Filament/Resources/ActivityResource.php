<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ActivityResource\Pages;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Spatie\Activitylog\Models\Activity;

/** Audit log of all admin actions (read-only). */
class ActivityResource extends Resource
{
    use \App\Filament\Concerns\TranslatesLabels;

    protected static ?string $model = Activity::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Activity log';

    protected static ?int $navigationSort = 5;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\TextEntry::make('causer.name')->label('User'),
            Infolists\Components\TextEntry::make('event'),
            Infolists\Components\TextEntry::make('subject_type')->formatStateUsing(fn ($state) => class_basename($state)),
            Infolists\Components\TextEntry::make('subject_id'),
            Infolists\Components\TextEntry::make('created_at')->dateTime(),
            Infolists\Components\KeyValueEntry::make('properties.old')->label('Before')->columnSpanFull(),
            Infolists\Components\KeyValueEntry::make('properties.attributes')->label('After')->columnSpanFull(),
        ])->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('causer'))
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->formatStateUsing(fn ($state) => \App\Support\Bangla::short($state))->sortable(),
                Tables\Columns\TextColumn::make('causer.name')->label('User')->placeholder('System'),
                Tables\Columns\TextColumn::make('event')->badge()->color(fn ($state) => ['created' => 'success', 'updated' => 'info', 'deleted' => 'danger'][$state] ?? 'gray'),
                Tables\Columns\TextColumn::make('subject_type')->label('Record')->formatStateUsing(fn ($state, $record) => class_basename($state).' #'.$record->subject_id),
                Tables\Columns\TextColumn::make('description')->limit(40),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('event')->options(['created' => 'Created', 'updated' => 'Updated', 'deleted' => 'Deleted']),
                Tables\Filters\SelectFilter::make('subject_type')->label('Record type')
                    ->options(fn () => Activity::distinct()->pluck('subject_type')->filter()->mapWithKeys(fn ($t) => [$t => class_basename($t)])),
                Tables\Filters\SelectFilter::make('causer_id')->label('User')->searchable()
                    ->options(fn () => \App\Models\User::where('type', 'staff')->pluck('name', 'id')),
            ])
            ->actions([Tables\Actions\ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageActivities::route('/')];
    }
}
