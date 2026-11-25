<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum BusinessNeed: string implements HasLabel
{
    case Recurrente = 'recurrente';
    case Puntual = 'puntual';
    case Ambos = 'ambos';

    public function getLabel(): string
    {
        return match ($this) {
            self::Recurrente => 'Mantenimiento recurrente',
            self::Puntual => 'Trabajos puntuales',
            self::Ambos => 'Las dos cosas',
        };
    }
}
