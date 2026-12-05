<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VideoResource\Pages;
use App\Models\Video;
use App\Support\Bangla;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class VideoResource extends Resource
{
    use \App\Filament\Concerns\TranslatesLabels;

    protected static ?string $model = Video::class;

    protected static ?string $navigationIcon = 'heroicon-o-play-circle';

    protected static ?string $navigationGroup = 'Media';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title_bn')->label('Title (Bangla)')->required()->columnSpanFull()
                ->live(onBlur: true)->afterStateUpdated(fn (Set $set, $state, string $operation) => $operation === 'create' ? $set('slug', Bangla::slug((string) $state, true)) : null),
            Forms\Components\TextInput::make('title_en')->label('Title (English)'),
            Forms\Components\TextInput::make('slug')->required()->unique(ignoreRecord: true),
            Forms\Components\TextInput::make('youtube_url')->label('YouTube URL')->required()->url()
                ->rule(fn () => fn ($attr, $value, $fail) => Video::parseYoutubeId($value) ? null : $fail('Not a valid YouTube URL.')),
            Forms\Components\Select::make('category_id')->relationship('category', 'name_bn')->searchable()->preload(),
            Forms\Components\DateTimePicker::make('published_at')->default(now())->native(false)->seconds(false),
            Forms\Components\Textarea::make('description')->columnSpanFull(),
            Forms\Components\Toggle::make('is_featured'),
            Forms\Components\Toggle::make('is_active')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('published_at', 'desc')->columns([
            Tables\Columns\ImageColumn::make('thumb')->label('')->state(fn (Video $r) => $r->thumbnail())->width(96)->height(54),
            Tables\Columns\TextColumn::make('title_bn')->label('Title')->searchable()->weight('semibold')->limit(60),
            Tables\Columns\TextColumn::make('published_at')->formatStateUsing(fn ($state) => \App\Support\Bangla::short($state))->sortable(),
            Tables\Columns\ToggleColumn::make('is_featured'),
            Tables\Columns\ToggleColumn::make('is_active'),
        ])->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()])
            ->bulkActions([Tables\Actions\DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageVideos::route('/')];
    }
}
