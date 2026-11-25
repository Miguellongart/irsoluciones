<?php

namespace App\Support;

use App\Models\Provider;
use App\Models\Service;
use Illuminate\Support\Collection;

/**
 * Ordena los prestadores activos según qué tan bien encajan con un pedido:
 * rubro (lo más importante), zona de cobertura y nivel de verificación.
 */
class ProviderMatcher
{
    /**
     * @param  array<int, int|string>  $serviceIds
     * @param  array<int, int|string>  $categoryIds
     * @return Collection<int, array{provider: Provider, matchesCategory: bool, matchesZone: bool, score: int}>
     */
    public static function rank(array $serviceIds, array $categoryIds, ?string $locality): Collection
    {
        $wanted = Service::whereIn('id', $serviceIds)->pluck('category_id')
            ->merge(array_map('intval', $categoryIds))
            ->unique();

        $localityWords = collect(explode(' ', Service::normalize((string) $locality)))
            ->filter(fn (string $word): bool => mb_strlen($word) >= 4);

        return Provider::query()
            ->where('is_active', true)
            ->with('categories:id')
            ->get()
            ->map(function (Provider $provider) use ($wanted, $localityWords): array {
                $matchesCategory = $provider->categories->pluck('id')->intersect($wanted)->isNotEmpty();
                $zones = Service::normalize((string) $provider->coverage_zones);
                $matchesZone = $localityWords->contains(fn (string $word): bool => str_contains($zones, $word));
                $verified = count($provider->verification_checks ?? []);

                return [
                    'provider' => $provider,
                    'matchesCategory' => $matchesCategory,
                    'matchesZone' => $matchesZone,
                    'score' => ($matchesCategory ? 100 : 0) + ($matchesZone ? 20 : 0) + $verified,
                ];
            })
            ->sortByDesc('score')
            ->values();
    }

    /**
     * Opciones agrupadas para el selector del panel.
     *
     * @param  array<int, int|string>  $serviceIds
     * @param  array<int, int|string>  $categoryIds
     * @return array<string, array<int, string>>
     */
    public static function options(array $serviceIds, array $categoryIds, ?string $locality, ?int $currentProviderId = null): array
    {
        $ranked = static::rank($serviceIds, $categoryIds, $locality);

        $label = function (array $match): string {
            $provider = $match['provider'];
            $parts = [$provider->name, 'verificación '.$provider->verificationProgress()];

            if ($match['matchesZone']) {
                $parts[] = 'cubre la zona';
            }

            return implode(' · ', $parts);
        };

        $groups = [
            'Sugeridos para este pedido' => $ranked->where('matchesCategory', true)->mapWithKeys(fn (array $m): array => [$m['provider']->id => $label($m)])->all(),
            'Otros prestadores' => $ranked->where('matchesCategory', false)->mapWithKeys(fn (array $m): array => [$m['provider']->id => $label($m)])->all(),
        ];

        // Mantiene visible un prestador asignado que ahora está inactivo.
        if ($currentProviderId && ! $ranked->contains(fn (array $m): bool => $m['provider']->id === $currentProviderId)) {
            $current = Provider::withTrashed()->find($currentProviderId);

            if ($current) {
                $groups['Asignado actualmente'] = [$current->id => $current->name.' · no disponible'];
            }
        }

        return array_filter($groups);
    }
}
