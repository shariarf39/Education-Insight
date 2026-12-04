<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AdPositionResource\Pages;
use App\Models\AdPosition;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AdPositionResource extends Resource
{
    use \App\Filament\Concerns\TranslatesLabels;

    protected static ?string $model = AdPosition::class;

    protected static ?string $navigationIcon = 'heroicon-o-view-columns';

    protected static ?string $navigationGroup = 'Monetisation';

    protected static ?string $navigationLabel = 'Ad positions';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->required(),
            Forms\Components\TextInput::make('key')->required()->unique(ignoreRecord: true)->alphaDash()
                ->helperText(__('Used in templates: <x-ad position="key"/>')),
            Forms\Components\TextInput::make('size')->placeholder('728x90'),
            Forms\Components\TextInput::make('description'),
            Forms\Components\Toggle::make('is_active')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('name')->weight('semibold'),
            Tables\Columns\TextColumn::make('key')->fontFamily('mono'),
            Tables\Columns\TextColumn::make('size'),
            Tables\Columns\TextColumn::make('ads_count')->counts('ads')->label('Ads'),
            Tables\Columns\ToggleColumn::make('is_active'),
        ])->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageAdPositions::route('/')];
    }
}
