<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HomepageSectionResource\Pages;
use App\Models\AdPosition;
use App\Models\Category;
use App\Models\HomepageSection;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class HomepageSectionResource extends Resource
{
    use \App\Filament\Concerns\TranslatesLabels;

    protected static ?string $model = HomepageSection::class;

    protected static ?string $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?string $navigationGroup = 'Homepage & Menus';

    protected static ?string $navigationLabel = 'Homepage builder';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('type')->options(HomepageSection::TYPES)->required()->live()->native(false),
            Forms\Components\TextInput::make('title_bn')->label('Title (Bangla)')->helperText(__('Leave blank to use the default/category name.')),
            Forms\Components\TextInput::make('title_en')->label('Title (English)'),
            Forms\Components\Select::make('category_id')->label('Category')->options(fn () => PostResource::categoryOptions())->searchable()
                ->required(fn (Get $get) => $get('type') === 'category')
                ->visible(fn (Get $get) => in_array($get('type'), ['category', 'results', 'jobs'], true))
                ->helperText(__('For Results/Jobs this adds related news next to the structured list.')),
            Forms\Components\Select::make('layout')->options(HomepageSection::LAYOUTS)->default('grid')
                ->visible(fn (Get $get) => $get('type') === 'category'),
            Forms\Components\TextInput::make('limit')->label('Number of items')->numeric()->minValue(1)->maxValue(30)->default(6)
                ->hidden(fn (Get $get) => in_array($get('type'), ['newsletter', 'ad'], true)),
            Forms\Components\Select::make('settings.position')->label('Ad position')->options(fn () => AdPosition::pluck('name', 'key'))
                ->visible(fn (Get $get) => $get('type') === 'ad'),
            Forms\Components\TagsInput::make('settings.category_slugs')->label('Category slugs to include')->placeholder('opinion, interview')
                ->visible(fn (Get $get) => $get('type') === 'opinion'),
            Forms\Components\Select::make('settings.ad_after')->label('Show an ad after this section')->options(fn () => AdPosition::pluck('name', 'key'))->placeholder('None'),
            Forms\Components\Toggle::make('is_active')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('order')
            ->defaultSort('order')
            ->description(__('Drag rows to reorder the homepage. Changes are live immediately (caches are refreshed automatically).'))
            ->columns([
                Tables\Columns\TextColumn::make('order')->label('#'),
                Tables\Columns\TextColumn::make('type')->formatStateUsing(fn ($state) => HomepageSection::TYPES[$state] ?? $state)->badge(),
                Tables\Columns\TextColumn::make('title_bn')->label('Title')->placeholder('(default)'),
                Tables\Columns\TextColumn::make('category.name_bn')->label('Category')->placeholder('—'),
                Tables\Columns\TextColumn::make('layout'),
                Tables\Columns\TextColumn::make('limit'),
                Tables\Columns\ToggleColumn::make('is_active')->label('Active'),
            ])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\ReplicateAction::make()->excludeAttributes(['order']), Tables\Actions\DeleteAction::make()])
            ->headerActions([
                Tables\Actions\Action::make('preview')->label('View homepage')->icon('heroicon-o-eye')->url(fn () => url('/'), true)->color('gray'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageHomepageSections::route('/')];
    }
}
