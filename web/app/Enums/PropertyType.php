<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PropertyType: string implements HasLabel
{
    case Casa = 'casa';
    case Departamento = 'departamento';
    case Local = 'local';
    case Otro = 'otro';

    public function getLabel(): string
    {
        return match ($this) {
            self::Casa => 'Casa',
            self::Departamento => 'Departamento',
            self::Local => 'Local u oficina',
            self::Otro => 'Otro inmueble',
        };
    }
}
