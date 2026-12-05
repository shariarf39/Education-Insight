<?php

namespace App\Filament\Resources;

use App\Filament\Resources\GalleryResource\Pages;
use App\Models\Gallery;
use App\Support\Bangla;
use Filament\Forms;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class GalleryResource extends Resource
{
    use \App\Filament\Concerns\TranslatesLabels;

    protected static ?string $model = Gallery::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Media';

    protected static ?string $navigationLabel = 'Photo galleries';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title_bn')->label('Title (Bangla)')->required()->columnSpanFull()
                ->live(onBlur: true)->afterStateUpdated(fn (Set $set, $state, string $operation) => $operation === 'create' ? $set('slug', Bangla::slug((string) $state, true)) : null),
            Forms\Components\TextInput::make('title_en')->label('Title (English)'),
            Forms\Components\TextInput::make('slug')->required()->unique(ignoreRecord: true),
            Forms\Components\TextInput::make('photographer'),
            Forms\Components\DateTimePicker::make('published_at')->default(now())->native(false)->seconds(false),
            Forms\Components\Textarea::make('description')->columnSpanFull(),
            SpatieMediaLibraryFileUpload::make('photos')->collection('photos')->multiple()->reorderable()->image()->imageEditor()
                ->panelLayout('grid')->maxFiles(80)->maxSize(10240)->columnSpanFull()->required(),
            Forms\Components\Toggle::make('is_active')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('published_at', 'desc')->columns([
            Tables\Columns\SpatieMediaLibraryImageColumn::make('photos')->collection('photos')->conversion('thumb')->limit(3)->stacked()->circular(),
            Tables\Columns\TextColumn::make('title_bn')->label('Title')->searchable()->weight('semibold'),
            Tables\Columns\TextColumn::make('published_at')->formatStateUsing(fn ($state) => \App\Support\Bangla::short($state))->sortable(),
            Tables\Columns\ToggleColumn::make('is_active'),
        ])->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageGalleries::route('/')];
    }
}
