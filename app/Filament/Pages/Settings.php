<?php

namespace App\Filament\Pages;

use App\Services\ContentCache;
use App\Services\SettingService;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Artisan;

/**
 * Site-wide settings (key-value, cached). Everything visible on the site is configurable here.
 */
class Settings extends Page implements HasForms
{
    use \App\Filament\Concerns\TranslatesPageLabels;
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'System';

    protected static ?int $navigationSort = 0;

    protected static string $view = 'filament.pages.settings';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('manage_settings') ?? false;
    }

    public function mount(): void
    {
        $all = app(SettingService::class)->all();
        $all['result_quick_links'] = json_decode((string) ($all['result_quick_links'] ?? '[]'), true) ?: [];
        foreach (['epaper_enabled', 'comments_auto_approve', 'maintenance_mode', 'weather_enabled', 'transliterate_slugs', 'facebook_auto_import'] as $bool) {
            $all[$bool] = ($all[$bool] ?? '0') === '1';
        }
        $this->form->fill($all);
    }

    public function form(Form $form): Form
    {
        return $form->statePath('data')->schema([
            Forms\Components\Tabs::make('Settings')->persistTabInQueryString()->tabs([
                Forms\Components\Tabs\Tab::make(__('General'))->icon('heroicon-o-building-office')->columns(2)->schema([
                    Forms\Components\TextInput::make('site_name_bn')->label('Site name (Bangla)')->required(),
                    Forms\Components\TextInput::make('site_name_en')->label('Site name (English)')->required(),
                    Forms\Components\TextInput::make('tagline_bn')->label('Tagline (Bangla)'),
                    Forms\Components\TextInput::make('tagline_en')->label('Tagline (English)'),
                    Forms\Components\Textarea::make('about_bn')->label('Short about (Bangla, footer)')->rows(3),
                    Forms\Components\Textarea::make('about_en')->label('Short about (English, footer)')->rows(3),
                    Forms\Components\TextInput::make('editor_name')->label('Editor line'),
                    Forms\Components\TextInput::make('publisher_name')->label('Publisher line'),
                    Forms\Components\TextInput::make('address')->columnSpanFull(),
                    Forms\Components\TextInput::make('phone'),
                    Forms\Components\TextInput::make('email')->email(),
                    Forms\Components\TextInput::make('ads_email')->label('Advertising email')->email(),
                    Forms\Components\TextInput::make('hijri_adjust')->label('Hijri date adjustment (days)')->numeric()->minValue(-2)->maxValue(2)
                        ->helperText(__('Bangladesh moon sighting is usually 1 day behind Umm al-Qura: use -1.')),
                ]),
                Forms\Components\Tabs\Tab::make(__('Branding'))->icon('heroicon-o-swatch')->columns(3)->schema([
                    Forms\Components\FileUpload::make('logo')->label('Logo (light)')->image()->disk('public')->directory('branding'),
                    Forms\Components\FileUpload::make('logo_dark')->label('Logo (dark mode)')->image()->disk('public')->directory('branding'),
                    Forms\Components\FileUpload::make('favicon')->image()->disk('public')->directory('branding'),
                    Forms\Components\ColorPicker::make('color_primary')->label('Primary (deep blue)'),
                    Forms\Components\ColorPicker::make('color_accent')->label('Accent (breaking / live)'),
                    Forms\Components\ColorPicker::make('color_secondary')->label('Secondary (education highlight)'),
                ]),
                Forms\Components\Tabs\Tab::make(__('Social & apps'))->icon('heroicon-o-share')->columns(2)->schema([
                    Forms\Components\TextInput::make('social_facebook')->url(),
                    Forms\Components\TextInput::make('social_youtube')->url(),
                    Forms\Components\TextInput::make('social_twitter')->label('X / Twitter')->url(),
                    Forms\Components\TextInput::make('social_linkedin')->url(),
                    Forms\Components\TextInput::make('social_instagram')->url(),
                    Forms\Components\TextInput::make('social_telegram')->url(),
                    Forms\Components\TextInput::make('app_android')->label('Google Play URL')->url(),
                    Forms\Components\TextInput::make('app_ios')->label('App Store URL')->url(),
                ]),
                Forms\Components\Tabs\Tab::make(__('Content'))->icon('heroicon-o-newspaper')->columns(2)->schema([
                    Forms\Components\Select::make('pagination_style')->options(['numbered' => 'Numbered pagination', 'infinite' => 'Infinite scroll']),
                    Forms\Components\TextInput::make('posts_per_page')->numeric()->minValue(6)->maxValue(48),
                    Forms\Components\TextInput::make('in_article_ad_after')->label('In-article ad after paragraph #')->numeric()->minValue(1),
                    Forms\Components\Toggle::make('transliterate_slugs')->label('Default to English (transliterated) slugs for new posts')->inline(false),
                    Forms\Components\Toggle::make('epaper_enabled')->label('E-paper enabled'),
                    Forms\Components\Repeater::make('result_quick_links')->label('Exam & Result Corner: official result links')->columnSpanFull()
                        ->schema([Forms\Components\TextInput::make('label')->required(), Forms\Components\TextInput::make('url')->url()->required()])
                        ->columns(2)->reorderable()->collapsible(),
                    Forms\Components\RichEditor::make('advertise_rate_card')->label('Advertise page: rate card')->columnSpanFull(),
                ]),
                Forms\Components\Tabs\Tab::make(__('Comments'))->icon('heroicon-o-chat-bubble-left-right')->schema([
                    Forms\Components\Radio::make('comments_mode')->options(['native' => 'Native comments with moderation', 'facebook' => 'Facebook comments', 'off' => 'Disabled']),
                    Forms\Components\Toggle::make('comments_auto_approve')->label('Auto-approve new comments'),
                    Forms\Components\Textarea::make('comment_blocked_words')->label('Blocked words (comma separated, matching comments go to spam)')->rows(3),
                ]),
                Forms\Components\Tabs\Tab::make(__('Integrations'))->icon('heroicon-o-puzzle-piece')->columns(2)->schema([
                    Forms\Components\TextInput::make('google_analytics_id')->label('Google Analytics 4 ID')->placeholder('G-XXXXXXX'),
                    Forms\Components\TextInput::make('gtm_id')->label('Google Tag Manager ID')->placeholder('GTM-XXXXXX'),
                    Forms\Components\TextInput::make('adsense_publisher_id')->label('AdSense publisher ID')->placeholder('ca-pub-XXXXXXXX'),
                    Forms\Components\TextInput::make('facebook_app_id')->label('Facebook App ID'),
                    Forms\Components\Placeholder::make('env_note')->hiddenLabel()->columnSpanFull()
                        ->content('Secrets (OneSignal, Turnstile, Google login, mail) are configured in the .env file, never in the database.'),
                ]),
                Forms\Components\Tabs\Tab::make(__('Facebook'))->icon('heroicon-o-arrow-down-tray')->columns(2)->schema([
                    Forms\Components\Placeholder::make('fb_status')->label(__('Connection'))->columnSpanFull()
                        ->content(function () {
                            $fb = app(\App\Services\FacebookImporter::class);
                            $last = \Illuminate\Support\Facades\Cache::get('facebook_last_import');
                            $state = $fb->isConfigured()
                                ? '<span style="color:#1B7A3A;font-weight:700">● '.e(__('Connected')).'</span>'
                                : '<span style="color:#D7263D;font-weight:700">● '.e(__('Not connected')).'</span>';
                            $page = e((string) config('services.facebook.page_id') ?: '—');
                            $lastLine = $last ? e(__('Last import: :date · :n new', ['date' => \App\Support\Bangla::short(\Illuminate\Support\Carbon::parse($last['at'])), 'n' => \App\Support\Bangla::number($last['imported'] ?? 0)])) : e(__('No import yet'));

                            return new \Illuminate\Support\HtmlString("{$state} &nbsp;·&nbsp; ".e(__('Page ID')).": <code>{$page}</code><br><span style=\"color:#64748B\">{$lastLine}</span>");
                        }),
                    Forms\Components\Select::make('facebook_import_category_id')->label(__('Default category for imported posts'))
                        ->options(fn () => \App\Filament\Resources\PostResource::categoryOptions())->searchable(),
                    Forms\Components\Select::make('facebook_import_author_id')->label(__('Author of imported posts'))
                        ->options(fn () => \App\Models\User::where('type', 'staff')->orderBy('name')->pluck('name', 'id')->all())->searchable(),
                    Forms\Components\Radio::make('facebook_import_status')->label(__('Save imported posts as'))
                        ->options(['draft' => __('Draft (review before publishing)'), 'published' => __('Publish immediately')])->default('draft'),
                    Forms\Components\Toggle::make('facebook_auto_import')->label(__('Import new Facebook posts automatically every hour'))->inline(false)
                        ->helperText(__('Needs the scheduler (cron) running on the server.')),
                    Forms\Components\Placeholder::make('fb_guide')->label(__('How to connect (one time, by the page admin)'))->columnSpanFull()
                        ->content(new \Illuminate\Support\HtmlString(view('filament.settings.facebook-guide')->render())),
                ]),
                Forms\Components\Tabs\Tab::make(__('Maintenance'))->icon('heroicon-o-wrench-screwdriver')->schema([
                    Forms\Components\Toggle::make('maintenance_mode')->label('Maintenance mode (public site shows a maintenance page; staff can still browse)'),
                    Forms\Components\Placeholder::make('tz')->label('Timezone')->content(config('app.timezone')),
                ]),
            ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        foreach (['logo', 'logo_dark', 'favicon'] as $file) {
            if (is_array($data[$file] ?? null)) {
                $data[$file] = array_values($data[$file])[0] ?? null;
            }
        }
        app(SettingService::class)->set($data);
        ContentCache::bump();
        Notification::make()->success()->title(__('Settings saved'))->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('clearCache')->label('Clear cache')->icon('heroicon-o-arrow-path')->color('gray')
                ->visible(fn () => auth()->user()->can('clear_cache'))
                ->requiresConfirmation()
                ->action(function () {
                    ContentCache::bump();
                    app(SettingService::class)->flush();
                    Artisan::call('cache:clear');
                    Artisan::call('view:clear');
                    Notification::make()->success()->title(__('All caches cleared'))->send();
                }),
        ];
    }
}
