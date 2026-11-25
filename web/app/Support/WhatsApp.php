<?php

namespace App\Support;

class WhatsApp
{
    /**
     * Arma un enlace wa.me para un número argentino (ver Phone::normalize).
     * Si el número no se puede interpretar, usa los dígitos tal cual.
     */
    public static function link(?string $phone, string $message = ''): ?string
    {
        $digits = ltrim((string) (Phone::normalize($phone) ?? preg_replace('/\D/', '', (string) $phone)), '+');

        if ($digits === '') {
            return null;
        }

        return 'https://wa.me/'.$digits.($message !== '' ? '?text='.rawurlencode($message) : '');
    }
}
