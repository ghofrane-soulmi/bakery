<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Back-office. Default Filament theme on purpose: brand colours and font live here only,
 * so a custom theme can be swapped in later without touching any resource.
 */
class AdminPanelProvider extends PanelProvider
{
    /** Modules whose app/Filament folder holds resources and pages. */
    private const MODULES = ['Oven', 'Catalog', 'Order', 'CakeRequest', 'Customer', 'Content', 'User'];

    public function panel(Panel $panel): Panel
    {
        $panel = $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('Atelier Dorée')
            ->colors([
                'primary' => Color::hex('#C8893B'),
                'gray' => Color::Stone,
            ])
            ->font('Inter')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->sidebarCollapsibleOnDesktop()
            // New orders and cake requests land in the bell (polled every 15 s).
            ->databaseNotifications()
            ->databaseNotificationsPolling('15s')
            ->navigationGroups([
                NavigationGroup::make('Production'),
                NavigationGroup::make('Ventes'),
                NavigationGroup::make('Catalogue'),
                NavigationGroup::make('Contenu'),
                NavigationGroup::make('Paramètres'),
            ])
            ->pages([Dashboard::class])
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
            ->authMiddleware([Authenticate::class]);

        foreach (self::MODULES as $module) {
            $base = base_path("Modules/{$module}/app/Filament");

            if (is_dir("{$base}/Resources")) {
                $panel->discoverResources(in: "{$base}/Resources", for: "Modules\\{$module}\\Filament\\Resources");
            }

            if (is_dir("{$base}/Pages")) {
                $panel->discoverPages(in: "{$base}/Pages", for: "Modules\\{$module}\\Filament\\Pages");
            }

            if (is_dir("{$base}/Widgets")) {
                $panel->discoverWidgets(in: "{$base}/Widgets", for: "Modules\\{$module}\\Filament\\Widgets");
            }
        }

        return $panel;
    }
}
