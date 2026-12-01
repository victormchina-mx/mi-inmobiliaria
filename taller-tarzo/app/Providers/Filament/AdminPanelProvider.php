<?php

namespace App\Providers\Filament;

use App\Enums\Rol;
use App\Filament\AvatarProviders\Iniciales;
use App\Filament\Resources\OrdenServicios\OrdenServicioResource;
use App\Models\OrdenServicio;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Panel principal del taller (/panel).
 */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('taller')
            ->path('panel')
            ->brandName(config('tarzo.nombre_comercial'))
            ->brandLogo(fn () => asset('img/marca/logo.png'))
            ->darkModeBrandLogo(fn () => asset('img/marca/logo-oscuro.png'))
            ->brandLogoHeight('2.4rem')
            ->favicon(fn () => asset('favicon.ico'))
            ->defaultAvatarProvider(Iniciales::class)
            ->login()
            ->passwordReset()
            ->profile(isSimple: false)
            ->multiFactorAuthentication(
                AppAuthentication::make()->recoverable(),
                // En consola (artisan) no hay usuario: no se consulta la sesión, que exige APP_KEY.
                isRequired: fn (): bool => app()->isProduction() && ! app()->runningInConsole()
                    && (bool) auth()->user()?->hasAnyRole([Rol::Dueno->value, Rol::Contabilidad->value]),
            )
            ->colors([
                // Naranja de la marca TarsoHub (#FA741B). Los tonos 500–800 se oscurecen para que el texto blanco
                // de los botones tenga contraste suficiente (≥ 4.5:1); si no, Filament los pinta pálidos.
                // Filament exige contraste en el fondo (600) y en el hover (500), por eso se ajustan los dos.
                'primary' => array_replace(Color::hex('#FA741B'), [
                    500 => 'oklch(0.565 0.169 47.321)', 600 => 'oklch(0.52 0.16 47.321)',
                    700 => 'oklch(0.47 0.145 47.321)', 800 => 'oklch(0.42 0.125 47.321)',
                ]),
                'gray' => Color::Slate,
            ])
            ->navigationGroups([
                NavigationGroup::make('Recepción'),
                NavigationGroup::make('Cotización'),
                NavigationGroup::make('Piso'),
                NavigationGroup::make('Almacén'),
                NavigationGroup::make('Clientes'),
                NavigationGroup::make('Postventa'),
                NavigationGroup::make('Facturación'),
                NavigationGroup::make('Reportes'),
                NavigationGroup::make('Catálogos'),
                NavigationGroup::make('Administración'),
            ])
            ->navigationItems([
                // Acceso de Contabilidad a las órdenes entregadas que faltan por facturar.
                NavigationItem::make('Órdenes por facturar')
                    ->group('Facturación')->sort(0)
                    ->icon('heroicon-o-clipboard-document-check')
                    ->url(fn () => OrdenServicioResource::getUrl('index', ['tab' => 'por_facturar']))
                    ->badge(fn () => ($n = OrdenServicio::porFacturar()->count()) ? (string) $n : null, color: 'warning')
                    ->isActiveWhen(fn () => request()->query('tab') === 'por_facturar')
                    ->visible(fn () => (bool) auth()->user()?->can('facturacion.gestionar')),
            ])
            ->sidebarCollapsibleOnDesktop()
            ->databaseNotifications()
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
