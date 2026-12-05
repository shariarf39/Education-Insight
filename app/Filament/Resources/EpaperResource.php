<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EpaperResource\Pages;
use App\Models\Epaper;
use Filament\Forms;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class EpaperResource extends Resource
{
    use \App\Filament\Concerns\TranslatesLabels;

    protected static ?string $model = Epaper::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationGroup = 'Media';

    protected static ?string $navigationLabel = 'E-paper';

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\DatePicker::make('date')->required()->unique(ignoreRecord: true)->default(today())->native(false),
            Forms\Components\TextInput::make('title'),
            SpatieMediaLibraryFileUpload::make('pages')->label('Page images (in order)')->collection('pages')->multiple()->reorderable()
                ->image()->panelLayout('grid')->maxSize(15360)->columnSpanFull(),
            SpatieMediaLibraryFileUpload::make('pdf')->label('Full PDF (optional)')->collection('pdf')->acceptedFileTypes(['application/pdf'])->maxSize(51200),
            Forms\Components\Toggle::make('is_published')->default(true)->inline(false),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('date', 'desc')->columns([
            Tables\Columns\TextColumn::make('date')->formatStateUsing(fn ($state) => \App\Support\Bangla::shortDate($state))->sortable()->weight('semibold'),
            Tables\Columns\TextColumn::make('title'),
            Tables\Columns\TextColumn::make('pages_count')->label('Pages')->state(fn (Epaper $r) => $r->getMedia('pages')->count()),
            Tables\Columns\ToggleColumn::make('is_published'),
        ])->modifyQueryUsing(fn ($query) => $query->with('media'))
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageEpapers::route('/')];
    }
}
