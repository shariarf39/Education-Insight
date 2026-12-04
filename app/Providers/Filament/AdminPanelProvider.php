<?php

namespace App\Providers\Filament;

use App\Http\Middleware\EnsureTwoFactorVerified;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Admin panel (Filament v3). Chosen over a hand-built Blade admin because it
 * delivers 25 CRUD modules, drag-and-drop ordering, tables with bulk actions,
 * charts and policy-based authorisation with far less code to maintain.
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
            ->brandLogo(fn () => asset('images/logo-header.png'))
            ->darkModeBrandLogo(fn () => asset('images/logo-header.png'))
            ->brandLogoHeight('3rem')
            ->favicon(fn () => asset('images/favicon.png'))
            ->colors([
                'primary' => Color::hex($primary),
                'danger' => Color::hex('#D7263D'),
                'success' => Color::hex('#1B7A3A'),
                'warning' => Color::hex('#B8913A'),
                'gray' => Color::Slate,
            ])
            ->font('Hind Siliguri')
            ->darkMode(true)
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth('full')
            ->databaseNotifications()
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->navigationGroups([
                NavigationGroup::make('News')->icon('heroicon-o-newspaper'),
                NavigationGroup::make('Homepage & Menus')->icon('heroicon-o-home'),
                NavigationGroup::make('Education')->icon('heroicon-o-academic-cap'),
                NavigationGroup::make('Media')->icon('heroicon-o-photo'),
                NavigationGroup::make('Engagement')->icon('heroicon-o-chat-bubble-left-right'),
                NavigationGroup::make('Monetisation')->icon('heroicon-o-currency-dollar'),
                NavigationGroup::make('SEO')->icon('heroicon-o-magnifying-glass'),
                NavigationGroup::make('Users')->icon('heroicon-o-users'),
                NavigationGroup::make('System')->icon('heroicon-o-cog-6-tooth')->collapsed(),
            ])
            ->navigationItems([
                NavigationItem::make('View website')
                    ->url(fn () => url('/'), shouldOpenInNewTab: true)
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->sort(100),
            ])
            ->renderHook(PanelsRenderHook::TOPBAR_START, fn () => Blade::render(
                '<a href="{{ \App\Filament\Resources\PostResource::getUrl(\'create\') }}" class="hidden md:inline-flex items-center gap-1 rounded-lg bg-primary-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-primary-500">+ Write news</a>'
            ))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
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
