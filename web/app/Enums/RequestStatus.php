<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum RequestStatus: string implements HasColor, HasLabel
{
    case Nuevo = 'nuevo';
    case Cotizado = 'cotizado';
    case Confirmado = 'confirmado';
    case Cerrado = 'cerrado';
    case Cancelado = 'cancelado';

    public function getLabel(): string
    {
        return match ($this) {
            self::Nuevo => 'Nuevo',
            self::Cotizado => 'Cotizado',
            self::Confirmado => 'Confirmado',
            self::Cerrado => 'Cerrado',
            self::Cancelado => 'Cancelado',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Nuevo => 'info',
            self::Cotizado => 'warning',
            self::Confirmado => 'primary',
            self::Cerrado => 'success',
            self::Cancelado => 'gray',
        };
    }

    /**
     * Texto que ve el cliente al consultar su pedido.
     */
    public function clientMessage(): string
    {
        return match ($this) {
            self::Nuevo => 'Recibimos tu solicitud. Te vamos a contactar para coordinar.',
            self::Cotizado => 'Te enviamos un presupuesto. Revisá tu WhatsApp o correo.',
            self::Confirmado => 'Trabajo confirmado. Coordinamos la visita con el prestador.',
            self::Cerrado => 'Trabajo finalizado. ¡Gracias por confiar en IR Soluciones!',
            self::Cancelado => 'La solicitud fue cancelada.',
        };
    }
}
