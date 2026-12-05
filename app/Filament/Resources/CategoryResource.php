<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CategoryResource\Pages;
use App\Models\Category;
use App\Support\Bangla;
use Filament\Forms;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CategoryResource extends Resource
{
    use \App\Filament\Concerns\TranslatesLabels;

    protected static ?string $model = Category::class;

    protected static ?string $navigationIcon = 'heroicon-o-folder';

    protected static ?string $navigationGroup = 'News';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name_bn';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->columns(2)->schema([
                Forms\Components\TextInput::make('name_bn')->label('Name (Bangla)')->required()->maxLength(120)
                    ->live(onBlur: true)->afterStateUpdated(fn (Set $set, $state, string $operation) => $operation === 'create' ? $set('slug', Bangla::slug((string) $state, true)) : null),
                Forms\Components\TextInput::make('name_en')->label('Name (English)')->maxLength(120),
                Forms\Components\TextInput::make('slug')->required()->unique(ignoreRecord: true)->maxLength(120)
                    ->rule('regex:/^[\p{L}\p{N}\p{M}-]+$/u')
                    ->notIn(['en', 'search', 'archive', 'tag', 'reporter', 'videos', 'photos', 'epaper', 'polls', 'notices', 'results', 'jobs', 'routines', 'education-calendar', 'p', 'feed', 'offline', 'account', 'login', 'register', 'profile', 'auth', 'ajax', 'go', 'share-card', config('portal.admin_path')])
                    ->helperText(__('Used in URLs, e.g. /exam-results. Reserved words (jobs, results, notices…) are not allowed.')),
                Forms\Components\Select::make('parent_id')->label('Parent category')->relationship('parent', 'name_bn', fn (Builder $query, ?Category $record) => $query->when($record, fn ($query) => $query->whereKeyNot($record->id)))
                    ->searchable()->preload()->placeholder('— Top level —'),
                Forms\Components\Textarea::make('description_bn')->label('Description (Bangla)')->rows(2),
                Forms\Components\Textarea::make('description_en')->label('Description (English)')->rows(2),
                Forms\Components\ColorPicker::make('color'),
                Forms\Components\TextInput::make('icon')->placeholder('heroicon or emoji'),
                SpatieMediaLibraryFileUpload::make('thumbnail')->collection('thumbnail')->image()->imageEditor()->helperText(__('Shown in the mega-menu.')),
                Forms\Components\TextInput::make('order')->numeric()->default(0),
            ]),
            Forms\Components\Section::make(__('Visibility & SEO'))->icon('heroicon-o-eye')->columns(3)->schema([
                Forms\Components\Toggle::make('is_active')->default(true),
                Forms\Components\Toggle::make('show_in_menu')->default(true),
                Forms\Components\Toggle::make('show_on_homepage')->default(true),
                Forms\Components\TextInput::make('seo_title')->maxLength(70)->columnSpan(3),
                Forms\Components\Textarea::make('seo_description')->rows(2)->maxLength(160)->columnSpan(3),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('order')
            ->defaultSort('order')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('parent')->withCount('posts'))
            ->columns([
                Tables\Columns\ColorColumn::make('color')->label(''),
                Tables\Columns\TextColumn::make('name_bn')->label('Name')->searchable(['name_bn', 'name_en', 'slug'])->weight('semibold')
                    ->formatStateUsing(fn ($state, Category $r) => ($r->parent ? '— ' : '').$state)
                    ->description(fn (Category $r) => $r->name_en),
                Tables\Columns\TextColumn::make('parent.name_bn')->label('Parent')->placeholder('—'),
                Tables\Columns\TextColumn::make('slug')->color('gray'),
                Tables\Columns\TextColumn::make('posts_count')->label('Posts')->numeric()->sortable(),
                Tables\Columns\ToggleColumn::make('show_in_menu')->label('Menu'),
                Tables\Columns\ToggleColumn::make('show_on_homepage')->label('Home'),
                Tables\Columns\ToggleColumn::make('is_active')->label('Active'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('parent_id')->label('Parent')->relationship('parent', 'name_bn'),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('open')->icon('heroicon-o-arrow-top-right-on-square')->iconButton()->url(fn (Category $r) => $r->url(), true),
                Tables\Actions\EditAction::make()->iconButton(),
                Tables\Actions\DeleteAction::make()->iconButton(),
                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([Tables\Actions\DeleteBulkAction::make()]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([\Illuminate\Database\Eloquent\SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageCategories::route('/'),
        ];
    }
}
