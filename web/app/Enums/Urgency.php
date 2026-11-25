<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum Urgency: string implements HasColor, HasLabel
{
    case Programable = 'programable';
    case Urgente = 'urgente';

    public function getLabel(): string
    {
        return match ($this) {
            self::Programable => 'Puedo programarlo',
            self::Urgente => 'Lo antes posible',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Programable => 'gray',
            self::Urgente => 'danger',
        };
    }
}
