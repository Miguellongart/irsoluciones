<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Http\Middleware\RequireAdminTwoFactor;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->profile(isSimple: false)
            // Segundo factor con app (Google Authenticator, Authy…). Obligatorio para Administración
            // (RequireAdminTwoFactor); operadores, técnicos y clientes pueden activarlo desde su perfil.
            ->multiFactorAuthentication([
                AppAuthentication::make()->recoverable()->brandName(config('irsoluciones.name')),
            ])
            ->brandName('IR Soluciones')
            ->brandLogo(asset('brand/logo-sm.webp'))
            ->brandLogoHeight('2.75rem')
            ->favicon(asset('brand/favicon.png'))
            ->font('Poppins')
            ->colors([
                'primary' => Color::hex('#0D6EFD'),
                'info' => Color::hex('#22D3EE'),
                'gray' => Color::Slate,
            ])
            ->navigationGroups(['Operación', 'Reportes', 'Catálogo', 'Configuración'])
            ->sidebarCollapsibleOnDesktop()
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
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
                // Las rutas del panel no pasan por el grupo "web": sin esto, /admin/login y las páginas
                // del panel no tendrían límite de peticiones (Livewire sí lo tiene).
                ThrottleRequests::class.':web',
            ])
            ->plugins([
                FilamentShieldPlugin::make()
                    ->navigationGroup('Configuración'),
            ])
            ->authMiddleware([
                Authenticate::class,
                RequireAdminTwoFactor::class,
            ]);
    }
}
