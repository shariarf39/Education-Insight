<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TagResource\Pages;
use App\Models\Tag;
use App\Support\Bangla;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class TagResource extends Resource
{
    use \App\Filament\Concerns\TranslatesLabels;

    protected static ?string $model = Tag::class;

    protected static ?string $navigationIcon = 'heroicon-o-hashtag';

    protected static ?string $navigationGroup = 'News';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name_bn';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name_bn')->label('Name (Bangla)')->required()
                ->live(onBlur: true)->afterStateUpdated(fn (Set $set, $state, string $operation) => $operation === 'create' ? $set('slug', Bangla::slug((string) $state)) : null),
            Forms\Components\TextInput::make('name_en')->label('Name (English)'),
            Forms\Components\TextInput::make('slug')->required()->unique(ignoreRecord: true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('posts'))
            ->defaultSort('posts_count', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('name_bn')->label('Tag')->searchable(['name_bn', 'name_en', 'slug'])->weight('semibold'),
                Tables\Columns\TextColumn::make('name_en')->label('English'),
                Tables\Columns\TextColumn::make('slug')->color('gray'),
                Tables\Columns\TextColumn::make('posts_count')->label('Posts')->sortable(),
            ])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()])
            ->bulkActions([
                Tables\Actions\BulkAction::make('merge')->label('Merge into…')->icon('heroicon-o-arrows-pointing-in')
                    ->visible(fn () => auth()->user()->can('merge_tag'))
                    ->form([Forms\Components\Select::make('target')->label('Keep this tag')->options(Tag::pluck('name_bn', 'id'))->searchable()->required()])
                    ->action(function (Collection $records, array $data) {
                        $target = (int) $data['target'];
                        DB::transaction(function () use ($records, $target) {
                            foreach ($records->where('id', '!=', $target) as $tag) {
                                $postIds = DB::table('post_tag')->where('tag_id', $tag->id)->pluck('post_id');
                                $existing = DB::table('post_tag')->where('tag_id', $target)->whereIn('post_id', $postIds)->pluck('post_id');
                                DB::table('post_tag')->insert($postIds->diff($existing)->map(fn ($p) => ['post_id' => $p, 'tag_id' => $target])->values()->all());
                                $tag->delete();
                            }
                        });
                        Notification::make()->success()->title(__('Tags merged'))->send();
                    })->deselectRecordsAfterCompletion(),
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageTags::route('/')];
    }
}
