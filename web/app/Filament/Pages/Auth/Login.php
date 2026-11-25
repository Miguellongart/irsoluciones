<?php

namespace App\Filament\Pages\Auth;

use App\Support\LoginProtection;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Notifications\Notification;
use Filament\Support\Components\Attributes\Exposed;

/**
 * Login del panel con bloqueo por cuenta (además del límite por IP que ya trae Filament).
 */
class Login extends BaseLogin
{
    #[Exposed]
    public function authenticate(): ?LoginResponse
    {
        $email = (string) ($this->data['email'] ?? '');

        if ($email !== '' && LoginProtection::isLocked($email)) {
            Notification::make()
                ->danger()
                ->title('Acceso bloqueado temporalmente')
                ->body('Hubo demasiados intentos con este correo. Probá de nuevo en '.LoginProtection::minutesUntilUnlocked($email).' minutos.')
                ->send();

            return null;
        }

        return parent::authenticate();
    }
}
