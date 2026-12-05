<?php

namespace App\Filament\Resources;

use AmidEsfahani\FilamentTinyEditor\TinyEditor;
use App\Filament\Resources\PostResource\Pages;
use App\Filament\Resources\PostResource\RelationManagers;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use App\Services\PostService;
use App\Support\Bangla;
use Filament\Forms;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PostResource extends Resource
{
    use \App\Filament\Concerns\TranslatesLabels;

    protected static ?string $model = Post::class;

    protected static ?string $navigationIcon = 'heroicon-o-newspaper';

    protected static ?string $navigationGroup = 'News';

    protected static ?string $navigationLabel = 'All news';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title_bn';

    public static function getNavigationBadge(): ?string
    {
        $pending = Post::where('status', Post::STATUS_PENDING)->count();

        return $pending ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    /** Statuses the current user may set. */
    public static function allowedStatuses(): array
    {
        $user = auth()->user();
        $statuses = [Post::STATUS_DRAFT => __('Draft'), Post::STATUS_PENDING => __('Pending Review')];
        if ($user?->can('approve_post')) {
            $statuses[Post::STATUS_APPROVED] = __('Approved');
        }
        if ($user?->can('publish_post')) {
            $statuses[Post::STATUS_SCHEDULED] = __('Scheduled');
            $statuses[Post::STATUS_PUBLISHED] = __('Published');
            $statuses[Post::STATUS_ARCHIVED] = __('Archived');
        }

        return $statuses;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Group::make([
                Forms\Components\Tabs::make('Post')->persistTabInQueryString()->tabs([
                    Forms\Components\Tabs\Tab::make(__('বাংলা'))->icon('heroicon-o-language')->schema([
                        Forms\Components\TextInput::make('shoulder_bn')->label('Shoulder / sub-headline (কাঁধ শিরোনাম)')->maxLength(255),
                        Forms\Components\TextInput::make('title_bn')->label('Headline (শিরোনাম)')->required()->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set, Get $get, ?string $state, string $operation) {
                                if ($operation === 'create' || blank($get('slug'))) {
                                    $set('slug', Bangla::slug((string) $state, (bool) $get('transliterate')));
                                }
                            }),
                        Forms\Components\Grid::make(3)->schema([
                            Forms\Components\TextInput::make('slug')->label('URL slug')->required()->maxLength(160)->columnSpan(2)
                                ->helperText(__('Bangla slugs are allowed. Changing the slug of a published post creates a 301 redirect automatically.')),
                            Forms\Components\Toggle::make('transliterate')->label('English (transliterated) slug')->dehydrated(false)->live()
                                ->afterStateUpdated(fn (Set $set, Get $get, $state) => $set('slug', Bangla::slug((string) $get('title_bn'), (bool) $state)))
                                ->inline(false),
                        ]),
                        Forms\Components\Textarea::make('excerpt_bn')->label('Summary / excerpt')->rows(2)->maxLength(500)->live(onBlur: true),
                        Forms\Components\Repeater::make('highlights')->label('Key points (এক নজরে)')
                            ->simple(Forms\Components\TextInput::make('point')->required()->maxLength(220)->placeholder(__('One short point per line')))
                            ->addActionLabel(__('Add key point'))->maxItems(6)->reorderable()->collapsible()->defaultItems(0)
                            ->helperText(__('Shown in a highlighted "At a glance" box at the top of the story.')),
                        TinyEditor::make('body_bn')->label('Body')->profile('news')->fileAttachmentsDisk('public')->fileAttachmentsDirectory('editor')
                            ->minHeight(480)->required()->columnSpanFull(),
                    ]),
                    Forms\Components\Tabs\Tab::make(__('English'))->icon('heroicon-o-globe-alt')->schema([
                        Forms\Components\Placeholder::make('en_help')->hiddenLabel()
                            ->content('Optional. When an English title and body are provided, the story is also published at /en/... with hreflang links.'),
                        Forms\Components\TextInput::make('shoulder_en')->label('Shoulder')->maxLength(255),
                        Forms\Components\TextInput::make('title_en')->label('Headline')->maxLength(255)
                            ->live(onBlur: true)->afterStateUpdated(fn (Set $set, Get $get, ?string $state) => blank($get('slug_en')) ? $set('slug_en', Bangla::slug((string) $state, true)) : null),
                        Forms\Components\TextInput::make('slug_en')->label('English slug')->maxLength(160),
                        Forms\Components\Textarea::make('excerpt_en')->rows(2)->maxLength(500),
                        TinyEditor::make('body_en')->label('Body')->profile('news')->fileAttachmentsDisk('public')->fileAttachmentsDirectory('editor')->minHeight(360),
                    ]),
                    Forms\Components\Tabs\Tab::make(__('Media'))->icon('heroicon-o-photo')->schema([
                        SpatieMediaLibraryFileUpload::make('featured')->label('Featured image')->collection('featured')
                            ->image()->imageEditor()->imageEditorAspectRatios(['16:9', '4:3', '1:1', null])->maxSize(8192)
                            ->customProperties(fn (Get $get) => ['alt' => $get('featured_alt')])
                            ->helperText(__('Converted automatically to WebP in 400/800/1280px sizes.')),
                        Forms\Components\TextInput::make('featured_alt')->label('Image alt text')->dehydrated(false)
                            ->requiredWith('featured')->maxLength(250)
                            ->afterStateHydrated(fn ($component, ?Post $record) => $component->state($record?->getFirstMedia('featured')?->getCustomProperty('alt'))),
                        Forms\Components\Grid::make(2)->schema([
                            Forms\Components\TextInput::make('image_caption')->label('Caption')->maxLength(255),
                            Forms\Components\TextInput::make('image_credit')->label('Photo credit')->maxLength(255),
                        ]),
                        Forms\Components\TextInput::make('featured_video_url')->label('Featured video (YouTube URL)')->url()->maxLength(255)
                            ->helperText(__('If set, the video is shown instead of the image on the article page.')),
                        SpatieMediaLibraryFileUpload::make('attachments')->label('Attachments (PDF notices, circulars, results)')
                            ->collection('attachments')->multiple()->reorderable()->downloadable()->maxSize(20480)
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']),
                    ]),
                    Forms\Components\Tabs\Tab::make(__('SEO'))->icon('heroicon-o-magnifying-glass')->schema([
                        Forms\Components\TextInput::make('seo_title')->maxLength(70)->helperText(__('Leave blank to use the headline.'))
                            ->live(debounce: 400)->hint(fn (?string $state) => mb_strlen((string) $state).' / 70 '.__('characters')),
                        Forms\Components\Textarea::make('seo_description')->rows(2)->maxLength(160)->helperText(__('Leave blank to use the excerpt.'))
                            ->live(debounce: 400)->hint(fn (?string $state) => mb_strlen((string) $state).' / 160 '.__('characters')),
                        Forms\Components\Placeholder::make('serp')->label(__('Google search preview'))
                            ->content(fn (Get $get) => new \Illuminate\Support\HtmlString(view('filament.posts.serp-preview', [
                                'title' => $get('seo_title') ?: $get('title_bn'),
                                'description' => $get('seo_description') ?: ($get('excerpt_bn') ?: \Illuminate\Support\Str::limit(strip_tags((string) $get('body_bn')), 160)),
                                'slug' => $get('slug'),
                            ])->render())),
                        Forms\Components\TextInput::make('seo_keywords')->maxLength(255)->helperText(__('Comma separated. Leave blank to use tags.')),
                        SpatieMediaLibraryFileUpload::make('og')->label('Social share image override (1200×630)')->collection('og')->image()->imageEditor()->imageEditorAspectRatios(['1.91:1']),
                    ]),
                ])->columnSpanFull(),
                Forms\Components\View::make('filament.posts.autosave')->visibleOn('edit'),
            ])->columnSpan(['lg' => 2]),

            Forms\Components\Group::make([
                Forms\Components\Section::make(__('Publish'))->schema([
                    Forms\Components\Select::make('status')->options(fn () => self::allowedStatuses())->default(Post::STATUS_DRAFT)->required()->native(false)->live(),
                    Forms\Components\DateTimePicker::make('published_at')->label(fn (Get $get) => $get('status') === Post::STATUS_SCHEDULED ? 'Publish at' : 'Published at')
                        ->seconds(false)->native(false)->timezone('Asia/Dhaka')
                        ->required(fn (Get $get) => $get('status') === Post::STATUS_SCHEDULED)
                        ->visible(fn (Get $get) => in_array($get('status'), [Post::STATUS_SCHEDULED, Post::STATUS_PUBLISHED, Post::STATUS_ARCHIVED], true)),
                    Forms\Components\Textarea::make('editor_notes')->rows(2)->helperText(__('Internal notes between reporter and editor.')),
                    Forms\Components\Placeholder::make('meta')->hiddenLabel()->visibleOn('edit')
                        ->content(fn (?Post $record) => $record ? __('Author').': '.($record->author?->name ?? '—').' · '.__('Views').': '.Bangla::number(number_format($record->views_count)).' · '.__('Updated at').': '.Bangla::ago($record->updated_at) : ''),
                ]),
                Forms\Components\Section::make(__('Classification'))->schema([
                    Forms\Components\Select::make('primary_category_id')->label('Primary category')->required()->native(false)->searchable()->preload()
                        ->options(fn () => self::categoryOptions())->live()
                        ->afterStateUpdated(function (Set $set, Get $get, $state) {
                            $cats = (array) $get('categories');
                            if ($state && ! in_array($state, $cats)) {
                                $set('categories', array_merge($cats, [$state]));
                            }
                        }),
                    Forms\Components\Select::make('categories')->relationship('categories', 'name_bn')->multiple()->preload()->searchable()
                        ->helperText(__('The primary category is always included.')),
                    Forms\Components\Select::make('tags')->relationship('tags', 'name_bn')->multiple()->searchable()->preload()
                        ->createOptionForm([
                            Forms\Components\TextInput::make('name_bn')->label('Tag (Bangla)')->required()->live(onBlur: true)->afterStateUpdated(fn (Set $set, $state) => $set('slug', Bangla::slug((string) $state))),
                            Forms\Components\TextInput::make('slug')->required()->unique('tags', 'slug'),
                        ]),
                    Forms\Components\Select::make('reporters')->relationship('reporters', 'name', fn (Builder $query) => $query->where('type', 'staff'))
                        ->multiple()->preload()->searchable()->default(fn () => auth()->user()?->is_reporter ? [auth()->id()] : []),
                    Forms\Components\TextInput::make('location')->label('Dateline / location')->placeholder('ঢাকা'),
                    Forms\Components\Select::make('related_ids')->label('Related stories (hand-picked)')->multiple()->searchable()->maxItems(4)
                        ->getSearchResultsUsing(fn (string $search, ?Post $record) => Post::published()->when($record, fn ($q) => $q->whereKeyNot($record->id))
                            ->where(fn ($q) => $q->where('title_bn', 'like', "%{$search}%")->orWhere('title_en', 'like', "%{$search}%"))
                            ->latest('published_at')->limit(20)->pluck('title_bn', 'id'))
                        ->getOptionLabelsUsing(fn (array $values) => Post::whereIn('id', $values)->pluck('title_bn', 'id')->all())
                        ->helperText(__('Shown first under "Read more". Leave empty for automatic suggestions.')),
                ]),
                Forms\Components\Section::make(__('Source & corrections'))->collapsible()->collapsed(fn (?Post $record) => ! ($record?->source_name || $record?->correction_note))->schema([
                    Forms\Components\TextInput::make('source_name')->label('Source name')->placeholder(__('e.g. Ministry of Education press release'))->maxLength(255),
                    Forms\Components\TextInput::make('source_url')->label('Source link')->url()->maxLength(500),
                    Forms\Components\Textarea::make('correction_note')->label('Correction note (public)')->rows(2)
                        ->helperText(__('If the story was corrected after publishing, explain what changed. It is shown to readers.')),
                    Forms\Components\DateTimePicker::make('corrected_at')->label('Corrected at')->seconds(false)->native(false)
                        ->visible(fn (Get $get) => filled($get('correction_note'))),
                ]),
                Forms\Components\Section::make(__('Flags'))->columns(2)->schema(
                    collect(Post::FLAGS)->map(fn ($label, $field) => Forms\Components\Toggle::make($field)->label(__($label))
                        ->default($field === 'allow_comments')
                        ->disabled(fn () => in_array($field, ['is_breaking', 'is_lead', 'is_featured'], true) && ! auth()->user()?->can('publish_post')))
                        ->values()->all()
                ),
            ])->columnSpan(['lg' => 1]),
        ])->columns(3);
    }

    public static function categoryOptions(): array
    {
        return Category::with('parent')->orderBy('order')->get()
            ->mapWithKeys(fn ($c) => [$c->id => ($c->parent ? $c->parent->name_bn.' › ' : '').$c->name_bn])->all();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                Tables\Columns\SpatieMediaLibraryImageColumn::make('featured')->collection('featured')->conversion('thumb')->label('')->width(80)->height(45),
                Tables\Columns\TextColumn::make('title_bn')->label('Headline')->searchable(['title_bn', 'title_en'])->limit(70)->weight('semibold')->wrap()
                    ->description(fn (Post $r) => collect([$r->is_breaking ? '⚡ Breaking' : null, $r->is_lead ? '★ Lead' : null, $r->is_live ? '● Live' : null, $r->locked_by && $r->locked_at?->gt(now()->subMinutes(2)) ? '🔒 '.$r->lockedBy?->name.' is editing' : null])->filter()->implode(' · ')),
                Tables\Columns\TextColumn::make('primaryCategory.name_bn')->label('Category')->badge()->color('gray')->toggleable(),
                Tables\Columns\TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => __(Post::STATUSES[$state] ?? $state))
                    ->color(fn ($state) => match ($state) {
                        'published' => 'success', 'pending' => 'warning', 'approved' => 'info', 'scheduled' => 'primary', 'archived' => 'gray', default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('author.name')->label('Author')->toggleable(),
                Tables\Columns\TextColumn::make('published_at')->dateTime('d M Y, h:i A')->sortable()->toggleable(),
                Tables\Columns\TextColumn::make('views_count')->label('Views')->numeric()->sortable()->toggleable(),
                Tables\Columns\TextColumn::make('updated_at')->since()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(collect(Post::STATUSES)->map(fn ($s) => __($s))->all())->multiple(),
                Tables\Filters\SelectFilter::make('primary_category_id')->label('Category')->options(fn () => self::categoryOptions())->searchable(),
                Tables\Filters\SelectFilter::make('author_id')->label('Author')->relationship('author', 'name', fn ($query) => $query->where('type', 'staff')),
                Tables\Filters\TernaryFilter::make('is_breaking')->label('Breaking'),
                Tables\Filters\TernaryFilter::make('is_lead')->label('Lead'),
                Tables\Filters\Filter::make('published_between')->form([
                    Forms\Components\DatePicker::make('from'),
                    Forms\Components\DatePicker::make('until'),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'], fn ($query, $d) => $query->whereDate('published_at', '>=', $d))
                    ->when($data['until'], fn ($query, $d) => $query->whereDate('published_at', '<=', $d))),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('view')->icon('heroicon-o-eye')->iconButton()->tooltip('View / preview')
                    ->url(fn (Post $r) => $r->isPublished() ? $r->url('bn') : $r->url('bn').'?preview=1', shouldOpenInNewTab: true),
                Tables\Actions\EditAction::make()->iconButton(),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('duplicate')->icon('heroicon-o-document-duplicate')->requiresConfirmation()
                        ->visible(fn () => auth()->user()->can('create_post'))
                        ->action(function (Post $r) {
                            $copy = app(PostService::class)->duplicate($r, auth()->user());
                            Notification::make()->success()->title(__('Post duplicated'))->send();

                            return redirect(self::getUrl('edit', ['record' => $copy]));
                        }),
                    Tables\Actions\DeleteAction::make(),
                    Tables\Actions\RestoreAction::make(),
                    Tables\Actions\ForceDeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('publish')->icon('heroicon-o-check-circle')->color('success')->requiresConfirmation()
                        ->visible(fn () => auth()->user()->can('publish_post'))
                        ->action(fn (Collection $records) => $records->each(fn (Post $p) => app(PostService::class)->publish($p, auth()->user())))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('archive')->icon('heroicon-o-archive-box')->requiresConfirmation()
                        ->visible(fn () => auth()->user()->can('publish_post'))
                        ->action(fn (Collection $records) => $records->each(fn (Post $p) => app(PostService::class)->archive($p)))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('unflag')->label('Remove breaking/lead flags')->icon('heroicon-o-flag')
                        ->visible(fn () => auth()->user()->can('publish_post'))
                        ->action(fn (Collection $records) => $records->each->update(['is_breaking' => false, 'is_lead' => false])),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with(['primaryCategory', 'author', 'media', 'lockedBy'])
            ->withoutGlobalScopes([SoftDeletingScope::class]);

        /** @var User $user */
        $user = auth()->user();
        if ($user && ! $user->can('edit_others_post')) {
            $query->where(fn ($query) => $query->where('author_id', $user->id)
                ->orWhereHas('reporters', fn ($r) => $r->where('users.id', $user->id)));
        }

        return $query;
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['title_bn', 'title_en', 'slug'];
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\LiveUpdatesRelationManager::class,
            RelationManagers\RevisionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPosts::route('/'),
            'create' => Pages\CreatePost::route('/create'),
            'edit' => Pages\EditPost::route('/{record}/edit'),
        ];
    }
}
