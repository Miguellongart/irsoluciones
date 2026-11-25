<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    /**
     * Carga (o actualiza) el catálogo oficial desde database/data/catalogo.php.
     * Es idempotente: se puede correr varias veces sin duplicar ni pisar
     * lo que la administradora activó o desactivó.
     */
    public function run(): void
    {
        $catalog = require database_path('data/catalogo.php');

        foreach ($catalog as $categoryIndex => $categoryData) {
            $category = Category::updateOrCreate(
                ['slug' => Str::slug($categoryData['name'])],
                [
                    'name' => $categoryData['name'],
                    'icon' => $categoryData['icon'],
                    'keywords' => $categoryData['keywords'],
                    'risk_warning' => $categoryData['risk'],
                    'expected_services' => $categoryData['expected'],
                    'sort_order' => $categoryIndex + 1,
                ],
            );

            foreach ($categoryData['services'] as $serviceIndex => $serviceName) {
                $service = Service::firstOrNew([
                    'category_id' => $category->id,
                    'name' => $serviceName,
                ]);

                $service->sort_order = $serviceIndex + 1;
                $service->save();
            }
        }

        $loaded = Service::count();
        $expected = collect($catalog)->sum('expected');

        $this->command?->info("Catálogo: {$loaded} de {$expected} servicios cargados en ".count($catalog).' categorías.');
    }
}
