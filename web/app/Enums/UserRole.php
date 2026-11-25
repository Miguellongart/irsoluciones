<?php

namespace App\Enums;

use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * Roles del panel (Filament Shield). El valor es el nombre del rol en la base.
 * Los permisos de cada rol se definen en RolesSeeder y se pueden ajustar en Configuración → Roles.
 */
enum UserRole: string implements HasDescription, HasLabel
{
    case Admin = 'super_admin';
    case Operador = 'operador';
    case Tecnico = 'tecnico';
    case Cliente = 'cliente';

    public function getLabel(): string
    {
        return match ($this) {
            self::Admin => 'Administración',
            self::Operador => 'Operador',
            self::Tecnico => 'Técnico',
            self::Cliente => 'Cliente',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Admin => 'Acceso total: montos, rentabilidad, catálogo, usuarios, roles y borrado.',
            self::Operador => 'Gestiona solicitudes, clientes y prestadores. No ve costos ni márgenes y no puede borrar.',
            self::Tecnico => 'Prestador con acceso: ve solo los trabajos que tiene asignados y actualiza su avance.',
            self::Cliente => 'Ve solo sus propios pedidos, su estado y sus presupuestos.',
        };
    }

    public static function labelFor(string $name): string
    {
        return self::tryFrom($name)?->getLabel() ?? $name;
    }
}
