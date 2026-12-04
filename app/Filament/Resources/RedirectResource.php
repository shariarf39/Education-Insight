<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RedirectResource\Pages;
use App\Models\Redirect;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class RedirectResource extends Resource
{
    use \App\Filament\Concerns\TranslatesLabels;

    protected static ?string $model = Redirect::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-uturn-right';

    protected static ?string $navigationGroup = 'SEO';

    protected static ?string $navigationLabel = 'Redirects (301)';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('from_path')->label('From path')->required()->placeholder('/old-path')
                ->dehydrateStateUsing(fn ($state) => '/'.ltrim(rawurldecode(parse_url($state, PHP_URL_PATH) ?: $state), '/')),
            Forms\Components\TextInput::make('to_path')->label('To (path or full URL)')->required()->placeholder('/new-path'),
            Forms\Components\Select::make('status_code')->options([301 => '301 Permanent', 302 => '302 Temporary', 410 => '410 Gone'])->default(301),
            Forms\Components\Toggle::make('is_active')->default(true)->inline(false),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            Tables\Columns\TextColumn::make('from_path')->searchable()->limit(60),
            Tables\Columns\TextColumn::make('to_path')->searchable()->limit(60),
            Tables\Columns\TextColumn::make('status_code')->badge(),
            Tables\Columns\TextColumn::make('hits')->sortable(),
            Tables\Columns\ToggleColumn::make('is_active'),
        ])->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()])
            ->bulkActions([Tables\Actions\DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageRedirects::route('/')];
    }
}
