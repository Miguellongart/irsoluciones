<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Segment: string implements HasLabel
{
    case Hogar = 'hogar';
    case Empresa = 'empresa';
    case Inmobiliaria = 'inmobiliaria';

    public function getLabel(): string
    {
        return match ($this) {
            self::Hogar => 'Hogar',
            self::Empresa => 'Empresa',
            self::Inmobiliaria => 'Inmobiliaria',
        };
    }
}
