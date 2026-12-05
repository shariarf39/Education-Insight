<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BreakingNewsResource\Pages;
use App\Models\BreakingNews;
use App\Models\Post;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class BreakingNewsResource extends Resource
{
    use \App\Filament\Concerns\TranslatesLabels;

    protected static ?string $model = BreakingNews::class;

    protected static ?string $navigationIcon = 'heroicon-o-bolt';

    protected static ?string $navigationGroup = 'Homepage & Menus';

    protected static ?string $navigationLabel = 'Breaking ticker';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title_bn')->label('Text (Bangla)')->required()->maxLength(255)->columnSpanFull(),
            Forms\Components\TextInput::make('title_en')->label('Text (English)')->maxLength(255)->columnSpanFull(),
            Forms\Components\Select::make('post_id')->label('Link to a post')->searchable()
                ->getSearchResultsUsing(fn (string $search) => Post::published()->where('title_bn', 'like', "%{$search}%")->latest('published_at')->limit(20)->pluck('title_bn', 'id'))
                ->getOptionLabelUsing(fn ($value) => Post::find($value)?->title_bn),
            Forms\Components\TextInput::make('url')->label('…or a custom URL')->url(),
            Forms\Components\DateTimePicker::make('expires_at')->label('Expires at')->seconds(false)->native(false)->default(now()->addHours(12)),
            Forms\Components\Toggle::make('is_active')->default(true)->inline(false),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('order')
            ->defaultSort('order')
            ->description(__('Breaking-flagged posts from the last 24 hours are also added to the ticker automatically.'))
            ->columns([
                Tables\Columns\TextColumn::make('title_bn')->label('Text')->limit(80)->weight('semibold'),
                Tables\Columns\TextColumn::make('expires_at')->formatStateUsing(fn ($state) => \App\Support\Bangla::short($state))->color(fn (BreakingNews $r) => $r->expires_at?->isPast() ? 'danger' : null)->placeholder('Never'),
                Tables\Columns\ToggleColumn::make('is_active'),
            ])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()])
            ->bulkActions([Tables\Actions\DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageBreakingNews::route('/')];
    }
}
