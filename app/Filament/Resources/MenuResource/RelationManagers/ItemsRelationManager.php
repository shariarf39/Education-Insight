<?php

namespace App\Filament\Resources\MenuResource\RelationManagers;

use App\Filament\Resources\PostResource;
use App\Models\MenuItem;
use App\Models\Page;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Multi-level menu items. Drag to reorder; choose a parent to nest (up to 3 levels).
 */
class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Menu items';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return __('Menu items');
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title_bn')->label('Label (Bangla)')->required(),
            Forms\Components\TextInput::make('title_en')->label('Label (English)'),
            Forms\Components\Select::make('type')->options(['category' => 'Category', 'page' => 'CMS page', 'url' => 'Custom URL', 'home' => 'Homepage'])->default('category')->live()->required(),
            Forms\Components\Select::make('category_id')->label('Category')->options(fn () => PostResource::categoryOptions())->searchable()
                ->visible(fn (Get $get) => $get('type') === 'category')->required(fn (Get $get) => $get('type') === 'category'),
            Forms\Components\Select::make('page_id')->label('Page')->options(fn () => Page::pluck('title_bn', 'id'))
                ->visible(fn (Get $get) => $get('type') === 'page')->required(fn (Get $get) => $get('type') === 'page'),
            Forms\Components\TextInput::make('url')->label('URL')->placeholder('/results or https://…')
                ->visible(fn (Get $get) => $get('type') === 'url')->required(fn (Get $get) => $get('type') === 'url'),
            Forms\Components\Select::make('parent_id')->label('Parent item')
                ->options(fn (?MenuItem $record) => $this->getOwnerRecord()->items()->when($record, fn ($query) => $query->whereKeyNot($record->id))->pluck('title_bn', 'id'))
                ->placeholder('— Top level —'),
            Forms\Components\Toggle::make('mega')->label('Mega menu (show sub-categories & latest posts)')->visible(fn (Get $get) => $get('type') === 'category'),
            Forms\Components\Toggle::make('new_tab')->label('Open in new tab'),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->reorderable('order')
            ->defaultSort('order')
            ->modifyQueryUsing(fn ($query) => $query->with(['parent', 'category', 'page']))
            ->columns([
                Tables\Columns\TextColumn::make('title_bn')->label('Label')->weight('semibold')
                    ->formatStateUsing(fn ($state, MenuItem $r) => ($r->parent_id ? '↳ ' : '').$state),
                Tables\Columns\TextColumn::make('parent.title_bn')->label('Parent')->placeholder('—'),
                Tables\Columns\TextColumn::make('type')->badge(),
                Tables\Columns\TextColumn::make('target')->label('Links to')->state(fn (MenuItem $r) => $r->category?->name_bn ?? $r->page?->title_bn ?? $r->url ?? 'Home'),
                Tables\Columns\IconColumn::make('mega')->boolean(),
            ])
            ->headerActions([Tables\Actions\CreateAction::make()])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()])
            ->bulkActions([Tables\Actions\DeleteBulkAction::make()]);
    }
}
