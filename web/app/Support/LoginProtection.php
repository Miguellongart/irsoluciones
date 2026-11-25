<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\LoginAttempt;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Protección del login del panel contra fuerza bruta.
 *
 * Filament ya limita 5 intentos por minuto por IP. Esto suma un bloqueo por cuenta: si un mismo correo
 * acumula muchos fallos (aunque vengan de IPs distintas), se bloquea un rato y se avisa a Administración.
 * Cada ingreso, correcto o fallido, queda registrado en «Configuración → Accesos».
 */
class LoginProtection
{
    public const MAX_FAILED_ATTEMPTS = 10;

    public const LOCK_SECONDS = 900;

    public static function accountKey(string $email): string
    {
        return 'login-account:'.sha1(Str::lower(trim($email)));
    }

    public static function isLocked(string $email): bool
    {
        return RateLimiter::tooManyAttempts(self::accountKey($email), self::MAX_FAILED_ATTEMPTS);
    }

    public static function minutesUntilUnlocked(string $email): int
    {
        return (int) ceil(RateLimiter::availableIn(self::accountKey($email)) / 60);
    }

    public static function recordFailure(Failed $event): void
    {
        $email = Str::lower(trim((string) ($event->credentials['email'] ?? '')));

        if ($email === '') {
            return;
        }

        RateLimiter::hit(self::accountKey($email), self::LOCK_SECONDS);
        $justLocked = RateLimiter::attempts(self::accountKey($email)) === self::MAX_FAILED_ATTEMPTS;

        self::log($email, $event->user instanceof User ? $event->user : null, successful: false, locked: $justLocked);

        if ($justLocked) {
            self::notifyAdmins($email);
        }
    }

    public static function recordLogin(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        RateLimiter::clear(self::accountKey($event->user->email));
        self::log($event->user->email, $event->user, successful: true);
    }

    private static function log(string $email, ?User $user, bool $successful, bool $locked = false): void
    {
        $request = request();

        LoginAttempt::create([
            'email' => Str::limit($email, 250, ''),
            'user_id' => $user?->id,
            'ip' => (string) $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            'successful' => $successful,
            'locked' => $locked,
        ]);
    }

    private static function notifyAdmins(string $email): void
    {
        $admins = User::whereHas('roles', fn ($query) => $query->where('name', UserRole::Admin->value))->get();

        if ($admins->isEmpty()) {
            return;
        }

        Notification::make()
            ->danger()
            ->title('Cuenta bloqueada por intentos fallidos')
            ->body('El acceso de '.$email.' quedó bloqueado '.(self::LOCK_SECONDS / 60).' minutos después de '.self::MAX_FAILED_ATTEMPTS.' contraseñas incorrectas. Última IP: '.request()->ip().'.')
            ->sendToDatabase($admins);
    }
}
