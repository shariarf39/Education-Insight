<?php

namespace App\Providers\Filament;

use App\Filament\Pages\TwoFactor;
use App\Http\Middleware\EnsureTwoFactorVerified;
use App\Http\Middleware\SetAdminLocale;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\MaxWidth;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Admin panel (Filament v3), branded for Education Insight 24/7:
 * navy sidebar with gold accents, English / বাংলা switch, quick actions,
 * newsroom dashboard and a branded login page.
 */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $primary = rescue(fn () => setting('color_primary', '#0E2A5C'), '#0E2A5C', false);

        return $panel
            ->default()
            ->id('admin')
            ->path(config('portal.admin_path'))
            ->login()
            ->passwordReset()
            ->profile(isSimple: false)
            ->brandName('Education Insight 24/7')
            ->brandLogo(fn () => asset('images/logo-header.webp'))
            ->darkModeBrandLogo(fn () => asset('images/logo-header.webp'))
            ->brandLogoHeight('3rem')
            ->favicon(fn () => asset('images/favicon.png'))
            ->colors([
                'primary' => Color::hex($primary),
                'danger' => Color::hex('#D7263D'),
                'success' => Color::hex('#1B7A3A'),
                'warning' => Color::hex('#B8913A'),
                'info' => Color::hex('#1C78C8'),
                'gray' => Color::Slate,
            ])
            ->font('Hind Siliguri')
            ->darkMode(true)
            ->defaultThemeMode(\Filament\Enums\ThemeMode::Light)
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('17rem')
            ->collapsedSidebarWidth('4.75rem')
            ->maxContentWidth(MaxWidth::Full)
            ->unsavedChangesAlerts()
            // SPA navigation: page changes swap only the content (no full reload of CSS/JS).
            // Screens with the TinyMCE editor always do a full load so the editor initialises cleanly.
            ->spa()
            ->spaUrlExceptions(fn (): array => collect(['posts', 'pages', 'notices', 'job-circulars', 'results'])
                ->flatMap(fn ($r) => [url(config('portal.admin_path').'/'.$r.'/*'), url(config('portal.admin_path').'/'.$r)])
                ->all())
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->globalSearchFieldKeyBindingSuffix()
            ->navigationGroups([
                // All groups start closed; see resources/views/filament/hooks/nav-state.blade.php.
                NavigationGroup::make(fn () => __('News'))->collapsed(),
                NavigationGroup::make(fn () => __('Homepage & Menus'))->collapsed(),
                NavigationGroup::make(fn () => __('Education'))->collapsed(),
                NavigationGroup::make(fn () => __('Media'))->collapsed(),
                NavigationGroup::make(fn () => __('Engagement'))->collapsed(),
                NavigationGroup::make(fn () => __('Monetisation'))->collapsed(),
                NavigationGroup::make(fn () => __('SEO'))->collapsed(),
                NavigationGroup::make(fn () => __('Users'))->collapsed(),
                NavigationGroup::make(fn () => __('System'))->collapsed(),
            ])
            ->userMenuItems([
                MenuItem::make()->label(fn () => __('View website'))->icon('heroicon-o-globe-alt')
                    ->url(fn () => url('/'), shouldOpenInNewTab: true),
                MenuItem::make()->label(fn () => __('My 2FA security'))->icon('heroicon-o-lock-closed')
                    ->url(fn () => TwoFactor::getUrl()),
                MenuItem::make()->label(fn () => app()->getLocale() === 'bn' ? 'English' : 'বাংলা')->icon('heroicon-o-language')
                    ->url(fn () => route('admin.locale', app()->getLocale() === 'bn' ? 'en' : 'bn')),
            ])
            // Theme stylesheet (plain CSS, no build step needed)
            // Reset sidebar group state per login / language before Alpine reads it
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.hooks.nav-state'))
            ->renderHook(PanelsRenderHook::STYLES_AFTER,fn () => '<link rel="stylesheet" href="'.asset('css/admin-theme.css').'?v='.@filemtime(public_path('css/admin-theme.css')).'">')
            // Topbar: quick actions + language switch
            ->renderHook(PanelsRenderHook::GLOBAL_SEARCH_BEFORE, fn () => view('filament.hooks.topbar-actions'))
            // Sidebar footer: help + version
            ->renderHook(PanelsRenderHook::BODY_END, fn () => view('filament.hooks.mobile-script'))
            ->renderHook(PanelsRenderHook::SIDEBAR_NAV_END, fn () => view('filament.hooks.sidebar-footer'))
            // Branded login page
            ->renderHook(PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE, fn () => '<p class="ei-login-note">'.e(__('For reporters, editors and administrators only.')).'</p>')
            ->renderHook(PanelsRenderHook::SIMPLE_PAGE_END, fn () => view('filament.hooks.login-footer'))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                SetAdminLocale::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                EnsureTwoFactorVerified::class,
            ]);
    }
}
