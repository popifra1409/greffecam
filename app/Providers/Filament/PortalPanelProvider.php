<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Filament\Navigation\MenuItem;
use App\Modules\Portal\Filament\Pages\Dashboard;
use Hasnayeen\Themes\ThemesPlugin;
use Hasnayeen\Themes\Http\Middleware\SetTheme;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;

class PortalPanelProvider extends PanelProvider
{
    /**
     * `viteTheme()` remplace le thème Filament par défaut au lieu de s'y
     * ajouter : sans ce rechargement, les composants Filament (boutons,
     * sections, champs) perdent leur feuille de style.
     */
    public function boot(): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::STYLES_AFTER,
            fn (): ?Htmlable => in_array(filament()->getCurrentPanel()?->getId(), ['portal', 'comptabilite'], true)
                ? FilamentAsset::getTheme('app')?->getHtml()
                : null,
        );

        FilamentView::registerRenderHook(
            PanelsRenderHook::SIDEBAR_NAV_START,
            fn (): ?Htmlable => auth()->check() ? view('filament.partials.sidebar-search') : null,
        );
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('portal')
            ->path('portal')
            ->login()
            ->profile()
            ->colors([
                'primary' => Color::Blue,
            ])
            ->viteTheme('resources/css/app.css')
            ->sidebarCollapsibleOnDesktop()
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->globalSearch(true)
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])

            ->renderHook(
                PanelsRenderHook::TOPBAR_END,
                fn () => view('filament.portal.topbar-shortcuts')
            )

            ->userMenuItems([
                'profile' => MenuItem::make()
                    ->label('Mon profil')
                    ->icon('heroicon-o-user-circle'),

                MenuItem::make()
                    ->label('Gestion des utilisateurs')
                    ->url('/portal/users')
                    ->icon('heroicon-o-users')
                    ->visible(fn() => auth()->user()?->hasAnyRole(['Super Administrateur', 'Administrateur']) ?? false),

                'logout' => MenuItem::make()
                    ->label('Déconnexion')
                    ->icon('heroicon-o-arrow-right-on-rectangle'),
            ])

            ->plugin(
                ThemesPlugin::make()
                    ->canViewThemesPage(fn() => auth()->user()?->hasRole(['Super Administrateur', 'Administrateur']) ?? false)
            )

            ->discoverResources(
                in: app_path('Modules/Portal/Filament/Resources'),
                for: 'App\\Modules\\Portal\\Filament\\Resources'
            )
            ->discoverPages(
                in: app_path('Modules/Portal/Filament/Pages'),
                for: 'App\\Modules\\Portal\\Filament\\Pages'
            )
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(
                in: app_path('Modules/Portal/Filament/Widgets'),
                for: 'App\\Modules\\Portal\\Filament\\Widgets'
            )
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
                SetTheme::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->brandName('Portail')
            ->navigationGroups(['Administration', 'Traçabilité']);
    }
}
