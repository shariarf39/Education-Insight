<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MediaResource\Pages;
use App\Models\MediaAsset;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Media Library: every file uploaded anywhere on the site (posts, galleries, ads…),
 * with search, folders, alt text and usage tracking (which record uses it).
 */
class MediaResource extends Resource
{
    use \App\Filament\Concerns\TranslatesLabels;

    protected static ?string $model = Media::class;

    protected static ?string $navigationIcon = 'heroicon-o-photo';

    protected static ?string $navigationGroup = 'Media';

    protected static ?string $navigationLabel = 'Media library';

    protected static ?string $modelLabel = 'media file';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->required(),
            Forms\Components\TextInput::make('custom_properties.alt')->label('Alt text')->maxLength(250),
            Forms\Components\TextInput::make('custom_properties.caption')->label('Caption'),
            Forms\Components\TextInput::make('custom_properties.folder')->label('Folder')->datalist(fn () => self::folders()),
        ]);
    }

    public static function folders(): array
    {
        return MediaAsset::query()->distinct()->pluck('folder')->merge(['general', 'news', 'education', 'ads', 'logos'])->unique()->values()->all();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\ImageColumn::make('preview')->label('')->state(fn (Media $r) => str_starts_with($r->mime_type, 'image/')
                    ? ($r->hasGeneratedConversion('thumb') ? $r->getUrl('thumb') : $r->getUrl()) : asset('images/placeholder.svg'))->width(80)->height(54),
                Tables\Columns\TextColumn::make('name')->searchable(['name', 'file_name'])->weight('semibold')->limit(40)
                    ->description(fn (Media $r) => $r->file_name),
                Tables\Columns\TextColumn::make('usage')->label('Used by')->state(fn (Media $r) => class_basename($r->model_type).' #'.$r->model_id.' · '.$r->collection_name)->badge()->color('gray'),
                Tables\Columns\TextColumn::make('custom_properties.alt')->label('Alt text')->placeholder('— missing —')->limit(30)->toggleable(),
                Tables\Columns\TextColumn::make('mime_type')->label('Type')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('size')->formatStateUsing(fn ($state) => number_format($state / 1024, 0).' KB')->sortable(),
                Tables\Columns\TextColumn::make('created_at')->formatStateUsing(fn ($state) => \App\Support\Bangla::ago($state))->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('model_type')->label('Used by')->options(fn () => Media::distinct()->pluck('model_type')->mapWithKeys(fn ($t) => [$t => class_basename($t)])),
                Tables\Filters\SelectFilter::make('collection_name')->label('Collection')->options(fn () => Media::distinct()->pluck('collection_name', 'collection_name')),
                Tables\Filters\Filter::make('images')->query(fn (Builder $query) => $query->where('mime_type', 'like', 'image/%')),
                Tables\Filters\Filter::make('missing_alt')->label('Missing alt text')->query(fn (Builder $query) => $query->where('mime_type', 'like', 'image/%')->where(fn ($query) => $query->whereNull('custom_properties->alt')->orWhere('custom_properties->alt', ''))),
                Tables\Filters\SelectFilter::make('folder')->options(fn () => array_combine(self::folders(), self::folders()))
                    ->query(fn (Builder $query, array $data) => $data['value'] ? $query->where('custom_properties->folder', $data['value']) : $query),
            ])
            ->actions([
                Tables\Actions\Action::make('copy')->label('URL')->icon('heroicon-o-link')->iconButton()
                    ->modalContent(fn (Media $r) => view('filament.media.url', ['media' => $r]))->modalSubmitAction(false),
                Tables\Actions\EditAction::make()->iconButton(),
                Tables\Actions\DeleteAction::make()->iconButton(),
            ])
            ->bulkActions([Tables\Actions\DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageMedia::route('/')];
    }
}
