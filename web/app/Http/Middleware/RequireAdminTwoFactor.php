<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Administración tiene acceso total, así que debe usar segundo factor: hasta activarlo
 * desde «Mi perfil» no puede usar el resto del panel. Los demás roles pueden activarlo si quieren.
 */
class RequireAdminTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            ! config('irsoluciones.require_admin_mfa')
            || ! $user instanceof User
            || ! $user->isAdmin()
            || filled($user->getAppAuthenticationSecret())
            || $request->routeIs('filament.admin.auth.profile', 'filament.admin.auth.logout')
        ) {
            return $next($request);
        }

        Notification::make()
            ->warning()
            ->title('Activá el segundo factor')
            ->body('Por seguridad, las cuentas de Administración necesitan un código de una app (Google Authenticator, Authy o similar) para entrar. Activalo en «Autenticación con app».')
            ->persistent()
            ->send();

        return redirect()->to(Filament::getProfileUrl());
    }
}
