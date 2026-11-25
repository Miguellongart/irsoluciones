<?php

namespace App\Support;

use App\Enums\RequestStatus;
use App\Models\Category;
use App\Models\ServiceRequest;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Rentabilidad de los trabajos cerrados, por rubro y por prestador.
 *
 * Si un trabajo incluye varios rubros, su facturación y su costo se reparten en partes iguales
 * entre esos rubros, para que la suma por rubro coincida con el total.
 */
class ProfitabilityReport
{
    /**
     * @return array{
     *     totals: array{jobs: int, revenue: float, cost: float, margin: float, margin_pct: float|null},
     *     by_category: list<array{name: string, jobs: int, revenue: float, cost: float, margin: float, margin_pct: float|null}>,
     *     by_provider: list<array{name: string, jobs: int, revenue: float, cost: float, margin: float, margin_pct: float|null}>,
     *     missing_amounts: int,
     * }
     */
    public static function build(?CarbonInterface $from = null): array
    {
        $requests = ServiceRequest::query()
            ->with(['services.category', 'categories', 'provider'])
            ->where('status', RequestStatus::Cerrado)
            ->when($from, fn ($query) => $query->where('closed_at', '>=', $from))
            ->get();

        $byCategory = [];
        $byProvider = [];

        foreach ($requests as $request) {
            $revenue = (float) $request->final_amount;
            $cost = (float) $request->provider_cost;

            /** @var Collection<int, Category> $categories */
            $categories = $request->services->pluck('category')
                ->merge($request->categories)
                ->filter()
                ->unique('id')
                ->values();

            $share = max($categories->count(), 1);
            $categoryNames = $categories->isEmpty() ? collect(['Sin rubro']) : $categories->pluck('name');

            foreach ($categoryNames as $name) {
                self::add($byCategory, $name, $revenue / $share, $cost / $share);
            }

            self::add($byProvider, $request->provider?->name ?? 'Sin prestador asignado', $revenue, $cost);
        }

        $totalRevenue = (float) $requests->sum(fn (ServiceRequest $request): float => (float) $request->final_amount);
        $totalCost = (float) $requests->sum(fn (ServiceRequest $request): float => (float) $request->provider_cost);

        return [
            'totals' => self::row('Total', $requests->count(), $totalRevenue, $totalCost),
            'by_category' => self::sorted($byCategory),
            'by_provider' => self::sorted($byProvider),
            'missing_amounts' => $requests->filter(fn (ServiceRequest $request): bool => $request->final_amount === null || $request->provider_cost === null)->count(),
        ];
    }

    /**
     * @param  array<string, array{jobs: int, revenue: float, cost: float}>  $bucket
     */
    protected static function add(array &$bucket, string $name, float $revenue, float $cost): void
    {
        $bucket[$name] ??= ['jobs' => 0, 'revenue' => 0.0, 'cost' => 0.0];
        $bucket[$name]['jobs']++;
        $bucket[$name]['revenue'] += $revenue;
        $bucket[$name]['cost'] += $cost;
    }

    /**
     * @param  array<string, array{jobs: int, revenue: float, cost: float}>  $bucket
     * @return list<array{name: string, jobs: int, revenue: float, cost: float, margin: float, margin_pct: float|null}>
     */
    protected static function sorted(array $bucket): array
    {
        return collect($bucket)
            ->map(fn (array $values, string $name): array => self::row($name, $values['jobs'], $values['revenue'], $values['cost']))
            ->sortByDesc('margin')
            ->values()
            ->all();
    }

    /**
     * @return array{name: string, jobs: int, revenue: float, cost: float, margin: float, margin_pct: float|null}
     */
    protected static function row(string $name, int $jobs, float $revenue, float $cost): array
    {
        $margin = $revenue - $cost;

        return [
            'name' => $name,
            'jobs' => $jobs,
            'revenue' => round($revenue, 2),
            'cost' => round($cost, 2),
            'margin' => round($margin, 2),
            'margin_pct' => $revenue > 0 ? round($margin / $revenue * 100, 1) : null,
        ];
    }
}
