<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LoginHistoryResource\Pages;
use App\Models\LoginHistory;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class LoginHistoryResource extends Resource
{
    use \App\Filament\Concerns\TranslatesLabels;

    protected static ?string $model = LoginHistory::class;

    protected static ?string $navigationIcon = 'heroicon-o-finger-print';

    protected static ?string $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Login history';

    protected static ?int $navigationSort = 6;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('view_activity_log') ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('user'))
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->formatStateUsing(fn ($state) => \App\Support\Bangla::short($state))->sortable(),
                Tables\Columns\TextColumn::make('user.name')->searchable(),
                Tables\Columns\IconColumn::make('successful')->boolean(),
                Tables\Columns\TextColumn::make('ip')->searchable(),
                Tables\Columns\TextColumn::make('user_agent')->limit(60)->toggleable(),
            ])
            ->filters([Tables\Filters\TernaryFilter::make('successful')]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageLoginHistories::route('/')];
    }
}
