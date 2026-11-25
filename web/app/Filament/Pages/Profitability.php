<?php

namespace App\Filament\Pages;

use App\Support\ProfitabilityReport;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use UnitEnum;

class Profitability extends Page
{
    use HasPageShield;

    protected string $view = 'filament.pages.profitability';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartPie;

    protected static string|UnitEnum|null $navigationGroup = 'Reportes';

    protected static ?string $navigationLabel = 'Rentabilidad';

    protected static ?string $title = 'Rentabilidad';

    protected static ?string $slug = 'rentabilidad';

    public const PERIODS = [
        'month' => 'Este mes',
        'quarter' => 'Últimos 3 meses',
        'year' => 'Este año',
        'all' => 'Todo',
    ];

    #[Url]
    public string $period = 'month';

    public function getSubheading(): ?string
    {
        return 'Trabajos cerrados según lo cobrado al cliente y lo pagado al prestador.';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $from = match ($this->period) {
            'quarter' => now()->subMonths(3)->startOfDay(),
            'year' => now()->startOfYear(),
            'all' => null,
            default => now()->startOfMonth(),
        };

        return [
            'report' => ProfitabilityReport::build($from),
            'periods' => self::PERIODS,
        ];
    }
}
