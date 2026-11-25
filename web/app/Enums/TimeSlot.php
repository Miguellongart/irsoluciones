<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum TimeSlot: string implements HasLabel
{
    case Manana = 'manana';
    case Tarde = 'tarde';
    case Indistinto = 'indistinto';

    public function getLabel(): string
    {
        return match ($this) {
            self::Manana => 'Mañana (8 a 13 h)',
            self::Tarde => 'Tarde (13 a 19 h)',
            self::Indistinto => 'Me da igual',
        };
    }
}
