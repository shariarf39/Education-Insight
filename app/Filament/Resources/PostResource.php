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

    /** Small colour dot shown before each headline-colour option. */
    protected static function swatch(string $background): string
    {
        return '<span style="display:inline-block;width:.9rem;height:.9rem;border-radius:9999px;vertical-align:-.12rem;margin-right:.5rem;'
            .'box-shadow:0 0 0 1px rgba(0,0,0,.15);background:'.e($background).'"></span>';
    }

    /** Light-mode colour for previewing the headline in the editor, or null. */
    protected static function titleColorPreview(Get $get): ?string
    {
        $key = (string) $get('title_color');
        if (isset(Post::TITLE_COLORS[$key])) {
            return Post::TITLE_COLORS[$key][1];
        }
        $custom = (string) $get('title_color_custom');

        return $key === 'custom' && preg_match('/^#[0-9a-fA-F]{6}$/', $custom) ? $custom : null;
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
            // ================= Writing area (wide) =================
            Forms\Components\Group::make([
                Forms\Components\View::make('filament.posts.focus-init'),
                Forms\Components\Tabs::make('Post')->persistTabInQueryString()->extraAttributes(['class' => 'ei-writer-tabs'])->tabs([
                    Forms\Components\Tabs\Tab::make(__('লেখা (বাংলা)'))->id('bangla')->icon('heroicon-o-pencil-square')->schema([
                        Forms\Components\TextInput::make('shoulder_bn')->hiddenLabel()->maxLength(255)
                            ->placeholder(__('Shoulder / sub-headline (optional)'))
                            ->extraInputAttributes(['class' => 'ei-shoulder-input']),
                        Forms\Components\Textarea::make('title_bn')->hiddenLabel()->required()->maxLength(255)->rows(1)
                            ->placeholder(__('Write the headline…'))
                            // The headline box previews the chosen headline colour.
                            ->extraInputAttributes(fn (Get $get) => ['class' => 'ei-headline-input']
                                + (($c = self::titleColorPreview($get)) ? ['style' => 'color:'.$c] : []), merge: true)
                            ->live(onBlur: true)
                            ->hint(fn (?string $state) => Bangla::number(mb_strlen((string) $state)).' '.__('characters').' · '.__('ideal 50–90'))
                            ->afterStateUpdated(function (Set $set, Get $get, ?string $state, string $operation) {
                                if ($operation === 'create' || blank($get('slug'))) {
                                    $set('slug', Bangla::slug((string) $state, (bool) $get('transliterate')));
                                }
                            }),
                        Forms\Components\Grid::make(['default' => 1, 'md' => 4])->schema([
                            Forms\Components\Select::make('title_color')->label(__('Headline color'))->native(false)->live()
                                ->placeholder(__('Default'))->allowHtml()->columnSpan(['md' => 2])
                                ->options(fn () => collect(Post::TITLE_COLORS)->map(fn ($c) => self::swatch($c[1]).e(__($c[0])))
                                    ->put('custom', self::swatch('conic-gradient(red,orange,yellow,green,blue,purple,red)').e(__('Custom color…')))->all())
                                ->afterStateHydrated(fn ($component, ?string $state) => $component->state(
                                    $state && ! isset(Post::TITLE_COLORS[$state]) ? 'custom' : $state))
                                ->dehydrateStateUsing(fn (?string $state, Get $get) => $state === 'custom' ? ($get('title_color_custom') ?: null) : $state)
                                ->helperText(__('Shown on the website wherever this headline appears.')),
                            Forms\Components\ColorPicker::make('title_color_custom')->label(__('Custom color'))->dehydrated(false)->live()
                                ->regex('/^#[0-9a-fA-F]{6}$/')->columnSpan(['md' => 2])
                                ->visible(fn (Get $get) => $get('title_color') === 'custom')
                                ->required(fn (Get $get) => $get('title_color') === 'custom')
                                ->afterStateHydrated(fn ($component, ?Post $record) => $component->state(
                                    $record && preg_match('/^#[0-9a-fA-F]{6}$/', (string) $record->title_color) ? $record->title_color : null)),
                        ]),
                        Forms\Components\Grid::make(['default' => 1, 'md' => 4])->extraAttributes(['class' => 'ei-slug-row'])->schema([
                            Forms\Components\TextInput::make('slug')->label('URL slug')->required()->maxLength(160)->columnSpan(['md' => 3])
                                ->prefix(fn () => parse_url(url('/'), PHP_URL_HOST).'/…/')
                                ->helperText(__('Bangla slugs are allowed. Changing the slug of a published post creates a 301 redirect automatically.')),
                            Forms\Components\Toggle::make('transliterate')->label('English (transliterated) slug')->dehydrated(false)->live()
                                ->afterStateUpdated(fn (Set $set, Get $get, $state) => $set('slug', Bangla::slug((string) $get('title_bn'), (bool) $state)))
                                ->inline(false),
                        ]),
                        Forms\Components\Textarea::make('excerpt_bn')->label('Summary / excerpt')->rows(2)->maxLength(500)->live(onBlur: true)
                            ->placeholder(__('Two lines that make readers want to read the story. Shown on cards and in Google.'))
                            ->hint(fn (?string $state) => Bangla::number(mb_strlen((string) $state)).' / '.Bangla::number(500)),
                        TinyEditor::make('body_bn')->label('Body')->profile('news')->fileAttachmentsDisk('public')->fileAttachmentsDirectory('editor')
                            ->minHeight(680)->required()->columnSpanFull()->extraAttributes(['class' => 'ei-body-editor']),
                        Forms\Components\Section::make(__('Key points (এক নজরে)'))->icon('heroicon-o-bolt')->collapsible()
                            ->collapsed(fn (?Post $record) => empty($record?->highlights))
                            ->description(__('Shown in a highlighted "At a glance" box at the top of the story.'))
                            ->schema([
                                Forms\Components\Repeater::make('highlights')->hiddenLabel()
                                    ->simple(Forms\Components\TextInput::make('point')->required()->maxLength(220)->placeholder(__('One short point per line')))
                                    ->addActionLabel(__('Add key point'))->maxItems(6)->reorderable()->defaultItems(0),
                            ]),
                    ]),
                    Forms\Components\Tabs\Tab::make(__('English'))->id('english')->icon('heroicon-o-globe-alt')->schema([
                        Forms\Components\Placeholder::make('en_help')->hiddenLabel()
                            ->content(__('Optional. When an English title and body are provided, the story is also published at /en/... with hreflang links.')),
                        Forms\Components\TextInput::make('shoulder_en')->hiddenLabel()->placeholder('Shoulder / sub-headline (optional)')->maxLength(255)
                            ->extraInputAttributes(['class' => 'ei-shoulder-input']),
                        Forms\Components\Textarea::make('title_en')->hiddenLabel()->placeholder('Write the English headline…')->maxLength(255)->rows(1)
                            ->extraInputAttributes(['class' => 'ei-headline-input ei-latin'])
                            ->live(onBlur: true)->afterStateUpdated(fn (Set $set, Get $get, ?string $state) => blank($get('slug_en')) ? $set('slug_en', Bangla::slug((string) $state, true)) : null),
                        Forms\Components\TextInput::make('slug_en')->label('English slug')->maxLength(160),
                        Forms\Components\Textarea::make('excerpt_en')->rows(2)->maxLength(500),
                        TinyEditor::make('body_en')->label('Body')->profile('news')->fileAttachmentsDisk('public')->fileAttachmentsDirectory('editor')->minHeight(560),
                    ]),
                    Forms\Components\Tabs\Tab::make(__('Video & attachments'))->id('media')->icon('heroicon-o-paper-clip')->schema([
                        Forms\Components\TextInput::make('featured_video_url')->label('Featured video (YouTube URL)')->url()->maxLength(255)
                            ->prefixIcon('heroicon-m-play-circle')
                            ->helperText(__('If set, the video is shown instead of the image on the article page.')),
                        SpatieMediaLibraryFileUpload::make('attachments')->label('Attachments (PDF notices, circulars, results)')
                            ->collection('attachments')->multiple()->reorderable()->downloadable()->maxSize(20480)
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']),
                    ]),
                    Forms\Components\Tabs\Tab::make(__('SEO'))->id('seo')->icon('heroicon-o-magnifying-glass')->schema([
                        Forms\Components\Placeholder::make('serp')->label(__('Google search preview'))
                            ->content(fn (Get $get) => new \Illuminate\Support\HtmlString(view('filament.posts.serp-preview', [
                                'title' => $get('seo_title') ?: $get('title_bn'),
                                'description' => $get('seo_description') ?: ($get('excerpt_bn') ?: \Illuminate\Support\Str::limit(strip_tags((string) $get('body_bn')), 160)),
                                'slug' => $get('slug'),
                            ])->render())),
                        Forms\Components\TextInput::make('seo_title')->maxLength(70)->helperText(__('Leave blank to use the headline.'))
                            ->live(debounce: 400)->hint(fn (?string $state) => Bangla::number(mb_strlen((string) $state)).' / '.Bangla::number(70).' '.__('characters')),
                        Forms\Components\Textarea::make('seo_description')->rows(2)->maxLength(160)->helperText(__('Leave blank to use the excerpt.'))
                            ->live(debounce: 400)->hint(fn (?string $state) => Bangla::number(mb_strlen((string) $state)).' / '.Bangla::number(160).' '.__('characters')),
                        Forms\Components\TextInput::make('seo_keywords')->maxLength(255)->helperText(__('Comma separated. Leave blank to use tags.')),
                        SpatieMediaLibraryFileUpload::make('og')->label('Social share image override (1200×630)')->collection('og')->image()->imageEditor()->imageEditorAspectRatios(['1.91:1']),
                    ]),
                ])->columnSpanFull(),
                Forms\Components\View::make('filament.posts.autosave')->visibleOn('edit'),
            ])->extraAttributes(['class' => 'ei-post-main'])->columnSpan(['default' => 'full', 'lg' => 2, 'xl' => 3]),

            // ================= Right panel =================
            Forms\Components\Group::make([
                Forms\Components\Section::make(__('Publish'))->icon('heroicon-o-paper-airplane')->schema([
                    Forms\Components\Select::make('status')->options(fn () => self::allowedStatuses())->default(Post::STATUS_DRAFT)->required()->native(false)->live(),
                    Forms\Components\DateTimePicker::make('published_at')->label(fn (Get $get) => $get('status') === Post::STATUS_SCHEDULED ? __('Publish at') : __('Published at'))
                        ->seconds(false)->native(false)->timezone('Asia/Dhaka')
                        ->required(fn (Get $get) => $get('status') === Post::STATUS_SCHEDULED)
                        ->visible(fn (Get $get) => in_array($get('status'), [Post::STATUS_SCHEDULED, Post::STATUS_PUBLISHED, Post::STATUS_ARCHIVED], true)),
                    Forms\Components\Textarea::make('editor_notes')->rows(2)->helperText(__('Internal notes between reporter and editor.')),
                    Forms\Components\Placeholder::make('meta')->hiddenLabel()->visibleOn('edit')
                        ->content(fn (?Post $record) => $record ? __('Author').': '.($record->author?->name ?? '—').' · '.__('Views').': '.Bangla::number(number_format($record->views_count)).' · '.__('Updated at').': '.Bangla::ago($record->updated_at) : ''),
                ]),
                Forms\Components\Section::make(__('Featured image'))->icon('heroicon-o-photo')->schema([
                    SpatieMediaLibraryFileUpload::make('featured')->hiddenLabel()->collection('featured')
                        ->image()->imageEditor()->imageEditorAspectRatios(['16:9', '4:3', '1:1', null])->maxSize(8192)
                        ->imagePreviewHeight('180')->panelAspectRatio('16:9')
                        ->customProperties(fn (Get $get) => ['alt' => $get('featured_alt')])
                        ->helperText(__('Converted automatically to WebP in 400/800/1280px sizes.')),
                    Forms\Components\TextInput::make('featured_alt')->label('Image alt text')->dehydrated(false)
                        ->maxLength(250)->placeholder(__('Optional: the headline is used if empty'))
                        ->afterStateHydrated(fn ($component, ?Post $record) => $component->state($record?->getFirstMedia('featured')?->getCustomProperty('alt'))),
                    Forms\Components\TextInput::make('image_caption')->label('Caption')->maxLength(255),
                    Forms\Components\TextInput::make('image_credit')->label('Photo credit')->maxLength(255),
                ]),
                Forms\Components\Section::make(__('Classification'))->icon('heroicon-o-tag')->schema([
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
                    Forms\Components\TextInput::make('location')->label('Dateline / location')->placeholder('ঢাকা')->prefixIcon('heroicon-m-map-pin'),
                    Forms\Components\Select::make('related_ids')->label('Related stories (hand-picked)')->multiple()->searchable()->maxItems(4)
                        ->getSearchResultsUsing(fn (string $search, ?Post $record) => Post::published()->when($record, fn ($q) => $q->whereKeyNot($record->id))
                            ->where(fn ($q) => $q->where('title_bn', 'like', "%{$search}%")->orWhere('title_en', 'like', "%{$search}%"))
                            ->latest('published_at')->limit(20)->pluck('title_bn', 'id'))
                        ->getOptionLabelsUsing(fn (array $values) => Post::whereIn('id', $values)->pluck('title_bn', 'id')->all())
                        ->helperText(__('Shown first under "Read more". Leave empty for automatic suggestions.')),
                ]),
                Forms\Components\Section::make(__('Flags'))->icon('heroicon-o-flag')->columns(2)->collapsible()->schema(
                    collect(Post::FLAGS)->map(fn ($label, $field) => Forms\Components\Toggle::make($field)->label(__($label))
                        ->default($field === 'allow_comments')
                        ->disabled(fn () => in_array($field, ['is_breaking', 'is_lead', 'is_featured'], true) && ! auth()->user()?->can('publish_post')))
                        ->values()->all()
                ),
                Forms\Components\Section::make(__('Source & corrections'))->icon('heroicon-o-link')->collapsible()->collapsed(fn (?Post $record) => ! ($record?->source_name || $record?->correction_note))->schema([
                    Forms\Components\TextInput::make('source_name')->label('Source name')->placeholder(__('e.g. Ministry of Education press release'))->maxLength(255),
                    Forms\Components\TextInput::make('source_url')->label('Source link')->url()->maxLength(500),
                    Forms\Components\Textarea::make('correction_note')->label('Correction note (public)')->rows(2)
                        ->helperText(__('If the story was corrected after publishing, explain what changed. It is shown to readers.')),
                    Forms\Components\DateTimePicker::make('corrected_at')->label('Corrected at')->seconds(false)->native(false)
                        ->visible(fn (Get $get) => filled($get('correction_note'))),
                ]),
            ])->extraAttributes(['class' => 'ei-post-aside'])->columnSpan(['default' => 'full', 'lg' => 1]),
        ])->columns(['default' => 1, 'lg' => 3, 'xl' => 4]);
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
                Tables\Columns\SpatieMediaLibraryImageColumn::make('featured')->collection('featured')->conversion('thumb')->label('')->width(80)->height(45)->visibleFrom('sm'),
                Tables\Columns\TextColumn::make('title_bn')->label('Headline')->searchable(['title_bn', 'title_en'])->limit(70)->weight('semibold')->wrap()
                    ->description(fn (Post $r) => collect([
                        $r->is_breaking ? '⚡ '.__('Breaking') : null,
                        $r->is_lead ? '★ '.__('Lead') : null,
                        $r->is_live ? '● '.__('Live blog') : null,
                        $r->locked_by && $r->locked_by !== auth()->id() && $r->locked_at?->gt(now()->subMinutes(2)) ? '🔒 '.$r->lockedBy?->name.' '.__('is editing') : null,
                    ])->filter()->implode(' · ')),
                Tables\Columns\TextColumn::make('primaryCategory.name_bn')->label('Category')->badge()->color('gray')->toggleable()->visibleFrom('md'),
                Tables\Columns\TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => __(Post::STATUSES[$state] ?? $state))
                    ->color(fn ($state) => match ($state) {
                        'published' => 'success', 'pending' => 'warning', 'approved' => 'info', 'scheduled' => 'primary', 'archived' => 'gray', default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('author.name')->label('Author')->toggleable()->visibleFrom('lg'),
                Tables\Columns\TextColumn::make('published_at')->formatStateUsing(fn ($state) => Bangla::short($state))->sortable()->toggleable(),
                Tables\Columns\TextColumn::make('views_count')->label('Views')->numeric()->sortable()->toggleable(),
                Tables\Columns\TextColumn::make('updated_at')->formatStateUsing(fn ($state) => \App\Support\Bangla::ago($state))->sortable()->toggleable(isToggledHiddenByDefault: true),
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
