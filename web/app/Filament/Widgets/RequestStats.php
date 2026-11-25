<?php

namespace App\Filament\Widgets;

use App\Enums\RequestStatus;
use App\Models\ServiceRequest;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class RequestStats extends StatsOverviewWidget
{
    use HasWidgetShield;

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $monthStart = now()->startOfMonth();

        $monthRequests = ServiceRequest::where('created_at', '>=', $monthStart)->count();
        $pending = ServiceRequest::where('status', RequestStatus::Nuevo)->count();
        $urgentPending = ServiceRequest::where('status', RequestStatus::Nuevo)->where('urgency', 'urgente')->count();

        $decided = ServiceRequest::whereIn('status', [RequestStatus::Confirmado, RequestStatus::Cerrado, RequestStatus::Cancelado])->count();
        $won = ServiceRequest::whereIn('status', [RequestStatus::Confirmado, RequestStatus::Cerrado])->count();
        $conversion = $decided > 0 ? round($won / $decided * 100) : null;

        $closedThisMonth = ServiceRequest::where('status', RequestStatus::Cerrado)->where('closed_at', '>=', $monthStart);
        $revenue = (float) (clone $closedThisMonth)->sum('final_amount');
        $margin = $revenue - (float) (clone $closedThisMonth)->sum('provider_cost');

        $stats = [
            Stat::make('Solicitudes este mes', $monthRequests)
                ->description('Desde el '.$monthStart->format('d/m'))
                ->icon('heroicon-o-inbox-arrow-down'),
            Stat::make('Sin atender', $pending)
                ->description($urgentPending > 0 ? "{$urgentPending} urgentes" : 'Ninguna urgente')
                ->color($urgentPending > 0 ? 'danger' : 'gray')
                ->icon('heroicon-o-bell-alert'),
            Stat::make('Conversión', $conversion === null ? '—' : "{$conversion}%")
                ->description($decided > 0 ? "{$won} de {$decided} solicitudes resueltas" : 'Todavía no hay solicitudes resueltas')
                ->icon('heroicon-o-arrow-trending-up'),
        ];

        if (auth()->user()?->canSeeFinancials()) {
            $stats[] = Stat::make('Facturado este mes', Number::currency($revenue, 'ARS', 'es_AR', 0))
                ->description('Margen: '.Number::currency($margin, 'ARS', 'es_AR', 0))
                ->icon('heroicon-o-banknotes');
        }

        return $stats;
    }
}
