<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Service;
use Illuminate\Support\Collection;

/**
 * Búsqueda del catálogo (sin tildes, con raíces y sinónimos). La usan la web y la API de la app.
 */
class CatalogSearch
{
    /**
     * @return array<int, string>
     */
    public static function words(string $term): array
    {
        return array_map(Service::stem(...), explode(' ', Service::normalize($term)));
    }

    /**
     * La categoría coincide por su nombre o sus palabras clave (ej.: «pintor» → Pintura).
     *
     * @param  array<int, string>  $words
     */
    public static function categoryMatches(Category $category, array $words): bool
    {
        $haystack = Service::normalize($category->name.' '.$category->keywords);

        return collect($words)->every(fn (string $word): bool => str_contains($haystack, $word));
    }

    /**
     * IDs de servicios que coinciden y de categorías que coinciden (por servicios o por nombre).
     *
     * @return array{services: array<int, int>, categories: array<int, int>}
     */
    public static function run(string $term): array
    {
        $categories = Category::active()->ordered()->get();
        $services = Service::query()->whereIn('category_id', $categories->pluck('id'))->search($term)->get(['id', 'category_id']);
        $words = self::words($term);

        /** @var Collection<int, int> $categoryIds */
        $categoryIds = $categories
            ->filter(fn (Category $category): bool => $services->contains('category_id', $category->id) || self::categoryMatches($category, $words))
            ->pluck('id');

        return [
            'services' => $services->pluck('id')->all(),
            'categories' => $categoryIds->values()->all(),
        ];
    }
}
