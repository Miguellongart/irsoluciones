<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Ficha de evaluación de cada prestador (8 puntos).
 */
enum ProviderCheck: string implements HasLabel
{
    case Identidad = 'identidad';
    case Experiencia = 'experiencia';
    case Referencias = 'referencias';
    case Matriculas = 'matriculas';
    case Seguros = 'seguros';
    case Presupuestos = 'presupuestos';
    case Cobertura = 'cobertura';
    case Reclamos = 'reclamos';

    public function getLabel(): string
    {
        return match ($this) {
            self::Identidad => 'Identidad, CUIT y situación de facturación verificados',
            self::Experiencia => 'Experiencia y trabajos anteriores comprobables',
            self::Referencias => 'Referencias de clientes contactadas',
            self::Matriculas => 'Matrículas o habilitaciones vigentes, si corresponden',
            self::Seguros => 'Seguros adecuados según el riesgo del trabajo',
            self::Presupuestos => 'Presupuestos y condiciones por escrito',
            self::Cobertura => 'Disponibilidad y zona de cobertura confirmadas',
            self::Reclamos => 'Procedimiento acordado para demoras, daños y reclamos',
        };
    }
}
