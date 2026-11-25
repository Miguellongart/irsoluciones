<?php

namespace App\Filament\Widgets;

use App\Enums\RequestStatus;
use App\Enums\Segment;
use App\Models\ServiceRequest;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\ChartWidget;

class RequestsBySegmentChart extends ChartWidget
{
    use HasWidgetShield;

    protected ?string $heading = 'Consultas y trabajos por segmento';

    protected ?string $description = 'Qué segmento trae consultas que se convierten en trabajos.';

    protected static ?int $sort = 2;

    protected function getData(): array
    {
        $segments = Segment::cases();

        $total = ServiceRequest::selectRaw('segment, count(*) as total')->groupBy('segment')->pluck('total', 'segment');
        $won = ServiceRequest::whereIn('status', [RequestStatus::Confirmado, RequestStatus::Cerrado])
            ->selectRaw('segment, count(*) as total')->groupBy('segment')->pluck('total', 'segment');

        return [
            'datasets' => [
                [
                    'label' => 'Consultas',
                    'data' => array_map(fn (Segment $segment): int => (int) ($total[$segment->value] ?? 0), $segments),
                    'backgroundColor' => '#0D6EFD',
                ],
                [
                    'label' => 'Trabajos confirmados',
                    'data' => array_map(fn (Segment $segment): int => (int) ($won[$segment->value] ?? 0), $segments),
                    'backgroundColor' => '#7B2FF7',
                ],
            ],
            'labels' => array_map(fn (Segment $segment): string => $segment->getLabel(), $segments),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
