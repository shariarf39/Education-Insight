<?php

namespace App\Filament\Pages;

use App\Services\SettingService;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\HtmlString;

class SeoTools extends Page implements HasForms
{
    use \App\Filament\Concerns\TranslatesPageLabels;
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-globe-alt';

    protected static ?string $navigationGroup = 'SEO';

    protected static ?string $navigationLabel = 'SEO settings & sitemaps';

    protected static ?string $title = 'SEO tools';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.settings';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('manage_seo') ?? false;
    }

    public function mount(): void
    {
        $this->form->fill(collect(app(SettingService::class)->all())->only(['default_seo_title', 'default_seo_description', 'default_seo_keywords', 'robots_txt'])->all());
    }

    public function form(Form $form): Form
    {
        $links = collect([
            'Sitemap index' => route('sitemap'),
            'Google News sitemap (48h)' => route('sitemap.news'),
            'Pages & categories sitemap' => route('sitemap.pages'),
            'RSS feed' => route('feed'),
            'robots.txt' => url('robots.txt'),
        ])->map(fn ($url, $label) => "<li><strong>{$label}:</strong> <a href=\"{$url}\" target=\"_blank\" class=\"text-primary-600 underline\">{$url}</a></li>")->implode('');

        return $form->statePath('data')->schema([
            Forms\Components\Section::make(__('Default meta (used when an editor leaves SEO fields blank)'))->icon('heroicon-o-document-magnifying-glass')->schema([
                Forms\Components\TextInput::make('default_seo_title')->maxLength(70),
                Forms\Components\Textarea::make('default_seo_description')->maxLength(160),
                Forms\Components\TextInput::make('default_seo_keywords'),
            ]),
            Forms\Components\Section::make(__('robots.txt'))->icon('heroicon-o-command-line')->schema([
                Forms\Components\Textarea::make('robots_txt')->rows(10)->extraInputAttributes(['class' => 'font-mono'])
                    ->helperText(__('{APP_URL} is replaced with the site URL.')),
            ]),
            Forms\Components\Section::make(__('Sitemaps, feeds & structured data'))->icon('heroicon-o-map')->schema([
                Forms\Components\Placeholder::make('links')->hiddenLabel()->content(new HtmlString("<ul class='space-y-1 text-sm'>{$links}</ul>")),
                Forms\Components\Placeholder::make('schema')->hiddenLabel()->content('Structured data emitted automatically: NewsArticle, BreadcrumbList, NewsMediaOrganization, WebSite + SearchAction, VideoObject, JobPosting, Person. Organisation details come from Settings → General.'),
            ]),
        ]);
    }

    public function save(): void
    {
        app(SettingService::class)->set($this->form->getState());
        foreach (['sitemap:index', 'sitemap:pages', 'sitemap:news'] as $key) {
            Cache::forget($key);
        }
        Notification::make()->success()->title(__('SEO settings saved'))->send();
    }
}
