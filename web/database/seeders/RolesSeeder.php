<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Roles y permisos iniciales. Es idempotente: se puede correr en cada despliegue.
 * Administración (super_admin) tiene todo por definición. Los permisos del resto se cargan
 * solo cuando el rol se crea por primera vez; después se ajustan desde Configuración → Roles
 * y este seeder no los pisa.
 */
class RolesSeeder extends Seeder
{
    /**
     * @return array<string, list<string>>
     */
    public static function matrix(): array
    {
        $operate = fn (string $model): array => ["ViewAny:{$model}", "View:{$model}", "Create:{$model}", "Update:{$model}"];
        $read = fn (string $model): array => ["ViewAny:{$model}", "View:{$model}"];

        return [
            UserRole::Operador->value => [
                ...$operate('ServiceRequest'),
                ...$operate('Client'),
                ...$operate('Provider'),
                ...$read('Category'),
                ...$read('Service'),
                'View:Board',
                'View:RequestStats',
                'View:LatestRequests',
                'View:RequestsBySegmentChart',
            ],
            UserRole::Tecnico->value => [
                'ViewAny:ServiceRequest',
                'View:ServiceRequest',
                'Update:ServiceRequest',
            ],
            UserRole::Cliente->value => [
                'ViewAny:ServiceRequest',
                'View:ServiceRequest',
            ],
        ];
    }

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Artisan::call('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions', '--no-interaction' => true]);

        Role::findOrCreate(UserRole::Admin->value, 'web');
        Permission::findOrCreate('View:Financials', 'web');

        foreach (self::matrix() as $roleName => $permissions) {
            foreach ($permissions as $permission) {
                Permission::findOrCreate($permission, 'web');
            }

            $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();

            if (! $role) {
                Role::create(['name' => $roleName, 'guard_name' => 'web'])->syncPermissions($permissions);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
