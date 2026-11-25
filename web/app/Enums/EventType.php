<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum EventType: string implements HasColor, HasIcon, HasLabel
{
    case Creada = 'creada';
    case Estado = 'estado';
    case Asignacion = 'asignacion';
    case Nota = 'nota';
    case Incidencia = 'incidencia';
    case WhatsApp = 'whatsapp';
    case Correo = 'correo';

    public function getLabel(): string
    {
        return match ($this) {
            self::Creada => 'Solicitud recibida',
            self::Estado => 'Cambio de estado',
            self::Asignacion => 'Prestador asignado',
            self::Nota => 'Nota',
            self::Incidencia => 'Incidencia',
            self::WhatsApp => 'WhatsApp',
            self::Correo => 'Correo al cliente',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Creada => 'info',
            self::Estado => 'primary',
            self::Asignacion => 'primary',
            self::Nota => 'gray',
            self::Incidencia => 'danger',
            self::WhatsApp => 'success',
            self::Correo => 'info',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Creada => 'heroicon-o-inbox-arrow-down',
            self::Estado => 'heroicon-o-arrow-path',
            self::Asignacion => 'heroicon-o-user-plus',
            self::Nota => 'heroicon-o-pencil-square',
            self::Incidencia => 'heroicon-o-exclamation-triangle',
            self::WhatsApp => 'heroicon-o-chat-bubble-left-right',
            self::Correo => 'heroicon-o-envelope',
        };
    }
}
