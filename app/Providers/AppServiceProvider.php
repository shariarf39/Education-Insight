<?php

namespace App\Providers;

use App\Models\Ad;
use App\Models\BreakingNews;
use App\Models\CalendarEvent;
use App\Models\Category;
use App\Models\Gallery;
use App\Models\HomepageSection;
use App\Models\JobCircular;
use App\Models\LoginHistory;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Notice;
use App\Models\Page;
use App\Models\Poll;
use App\Models\Post;
use App\Models\Result;
use App\Models\Routine;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\User;
use App\Models\Video;
use App\Observers\PostObserver;
use App\Services\ContentCache;
use App\Services\SettingService;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingService::class);
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction() && ! $this->app->runningInConsole() && ! request()->is(config('portal.admin_path').'*', 'livewire/*'));

        Paginator::defaultView('vendor.pagination.portal');

        Post::observe(PostObserver::class);

        \Illuminate\Support\Facades\View::composer('layouts.public', \App\View\Composers\LayoutComposer::class);

        // Admin panel: run every label through the translator (lang/bn.json) for the English/বাংলা switch.
        \Filament\Forms\Components\Field::configureUsing(fn ($c) => $c->translateLabel());
        \Filament\Tables\Columns\Column::configureUsing(fn ($c) => $c->translateLabel());
        \Filament\Tables\Filters\BaseFilter::configureUsing(fn ($c) => $c->translateLabel());
        \Filament\Actions\StaticAction::configureUsing(fn ($c) => $c->translateLabel());
        \Filament\Infolists\Components\Entry::configureUsing(fn ($c) => $c->translateLabel());

        // Newsroom editor (TinyMCE "news" profile): article-like canvas, styles, colours, captions…
        \AmidEsfahani\FilamentTinyEditor\TinyEditor::configureUsing(function (\AmidEsfahani\FilamentTinyEditor\TinyEditor $editor) {
            $editor->setCustomConfigs(fn () => (fn () => $this->profile)->call($editor) === 'news' ? \App\Support\EditorConfig::news() : []);
        });

        // Friendlier tables: striped rows, sensible page sizes, remembered filters/search/sort.
        \Filament\Tables\Table::configureUsing(fn (\Filament\Tables\Table $table) => $table
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(10)
            ->persistFiltersInSession()
            ->persistSearchInSession()
            ->persistSortInSession()
            ->filtersTriggerAction(fn ($action) => $action->button()->label(__('Filters')))
            ->emptyStateIcon('heroicon-o-inbox-stack')
            ->emptyStateHeading(fn () => __('Nothing here yet'))
            ->emptyStateDescription(fn () => __('Use the “New” button above to add the first item.')));

        // Compact row actions: icon buttons with tooltips (cleaner, modern tables).
        foreach ([\Filament\Tables\Actions\EditAction::class, \Filament\Tables\Actions\ViewAction::class, \Filament\Tables\Actions\DeleteAction::class,
            \Filament\Tables\Actions\RestoreAction::class, \Filament\Tables\Actions\ForceDeleteAction::class, \Filament\Tables\Actions\ReplicateAction::class] as $rowAction) {
            $rowAction::configureUsing(fn ($action) => $action->iconButton()->tooltip(fn ($action) => $action->getLabel()));
        }
        // "New …" buttons get a plus icon; modals slide in from the side for comfortable editing.
        \Filament\Actions\CreateAction::configureUsing(fn ($action) => $action->icon('heroicon-m-plus'));
        \Filament\Tables\Actions\CreateAction::configureUsing(fn ($action) => $action->icon('heroicon-m-plus'));
        \Illuminate\Support\Facades\Blade::directive('bn', fn ($e) => "<?php echo e(bn($e)); ?>");

        // Any change to site-structure content invalidates cached fragments.
        foreach ([Category::class, Tag::class, Menu::class, MenuItem::class, HomepageSection::class, BreakingNews::class, Ad::class,
            Page::class, Poll::class, Gallery::class, Video::class, Notice::class, JobCircular::class, Result::class, Routine::class,
            CalendarEvent::class] as $model) {
            $model::saved(fn () => ContentCache::bump());
            $model::deleted(fn () => ContentCache::bump());
        }
        Setting::saved(fn () => app(SettingService::class)->flush());

        Gate::policy(\Spatie\MediaLibrary\MediaCollections\Models\Media::class, \App\Policies\MediaPolicy::class);
        Gate::policy(\Spatie\Permission\Models\Role::class, \App\Policies\RolePolicy::class);
        Gate::policy(\Spatie\Activitylog\Models\Activity::class, \App\Policies\ActivityPolicy::class);

        // Super Admin bypasses all permission checks.
        Gate::before(fn (User $user) => $user->hasRole('Super Admin') ? true : null);

        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(10)->letters()->mixedCase()->numbers()->symbols()->uncompromised()
            : Password::min(8));

        RateLimiter::for('comments', fn (Request $r) => Limit::perMinute(3)->by($r->ip()));
        RateLimiter::for('forms', fn (Request $r) => Limit::perMinute(5)->by($r->ip()));
        RateLimiter::for('votes', fn (Request $r) => Limit::perMinute(10)->by($r->ip()));
        RateLimiter::for('search', fn (Request $r) => Limit::perMinute(60)->by($r->ip()));
        RateLimiter::for('login', fn (Request $r) => Limit::perMinute(5)->by(strtolower((string) $r->input('email')).'|'.$r->ip()));

        // Sub-folder installs: fix Livewire's root-relative script/update URLs (runs after Livewire injects them).
        Event::listen(\Illuminate\Foundation\Http\Events\RequestHandled::class,
            fn ($e) => \App\Http\Middleware\SubfolderLivewireFix::fix($e->request, $e->response));

        Event::listen(Login::class, function (Login $event) {
            if ($event->user instanceof User) {
                $event->user->forceFill(['last_login_at' => now(), 'last_login_ip' => request()->ip()])->saveQuietly();
                LoginHistory::create(['user_id' => $event->user->id, 'ip' => request()->ip(), 'user_agent' => substr((string) request()->userAgent(), 0, 500), 'successful' => true]);
            }
        });
        Event::listen(Failed::class, function (Failed $event) {
            if ($event->user instanceof User) {
                LoginHistory::create(['user_id' => $event->user->id, 'ip' => request()->ip(), 'user_agent' => substr((string) request()->userAgent(), 0, 500), 'successful' => false]);
            }
        });
    }
}
