<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Solo datos reales: el catálogo. No se cargan clientes, pedidos ni prestadores ficticios.
     */
    public function run(): void
    {
        $this->call([CatalogSeeder::class, RolesSeeder::class]);
    }
}
