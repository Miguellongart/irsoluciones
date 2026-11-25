<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Service;
use Illuminate\Database\Eloquent\Collection;

/**
 * Lo que eligió el cliente: servicios puntuales y consultas generales por rubro.
 * Vive en la sesión para que no se pierda al navegar.
 */
class ServiceSelection
{
    private const SERVICES_KEY = 'irs.selected_services';

    private const CATEGORIES_KEY = 'irs.selected_categories';

    /**
     * @return array<int, int>
     */
    public static function ids(): array
    {
        return array_values(array_unique(array_map('intval', session(self::SERVICES_KEY, []))));
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public static function set(array $ids): void
    {
        session([self::SERVICES_KEY => Service::whereIn('id', array_map('intval', $ids))->pluck('id')->all()]);
    }

    public static function add(int $id): void
    {
        static::set([...static::ids(), $id]);
    }

    public static function remove(int $id): void
    {
        static::set(array_diff(static::ids(), [$id]));
    }

    /**
     * @return array<int, int>
     */
    public static function categoryIds(): array
    {
        return array_values(array_unique(array_map('intval', session(self::CATEGORIES_KEY, []))));
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public static function setCategories(array $ids): void
    {
        session([self::CATEGORIES_KEY => Category::whereIn('id', array_map('intval', $ids))->pluck('id')->all()]);
    }

    public static function toggleCategory(int $id): void
    {
        $current = static::categoryIds();

        static::setCategories(in_array($id, $current, true) ? array_diff($current, [$id]) : [...$current, $id]);
    }

    public static function removeCategory(int $id): void
    {
        static::setCategories(array_diff(static::categoryIds(), [$id]));
    }

    public static function count(): int
    {
        return count(static::ids()) + count(static::categoryIds());
    }

    public static function isEmpty(): bool
    {
        return static::count() === 0;
    }

    public static function clear(): void
    {
        session()->forget([self::SERVICES_KEY, self::CATEGORIES_KEY]);
    }

    /**
     * @return Collection<int, Service>
     */
    public static function services(): Collection
    {
        return Service::with('category')->whereIn('id', static::ids())->get();
    }

    /**
     * @return Collection<int, Category>
     */
    public static function categories(): Collection
    {
        return Category::whereIn('id', static::categoryIds())->ordered()->get();
    }
}
