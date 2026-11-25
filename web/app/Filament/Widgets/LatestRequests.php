<?php

namespace App\Filament\Widgets;

use App\Enums\RequestStatus;
use App\Filament\Resources\ServiceRequests\ServiceRequestResource;
use App\Models\ServiceRequest;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class LatestRequests extends TableWidget
{
    use HasWidgetShield;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Solicitudes sin atender';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => ServiceRequest::query()
                ->where('status', RequestStatus::Nuevo)
                ->with(['services', 'categories'])
                ->orderByRaw("case when urgency = 'urgente' then 0 else 1 end")
                ->latest())
            ->emptyStateHeading('No hay solicitudes pendientes')
            ->recordUrl(fn (ServiceRequest $record): string => ServiceRequestResource::getUrl('edit', ['record' => $record]))
            ->columns([
                TextColumn::make('code')->label('ID')->weight('bold'),
                TextColumn::make('created_at')->label('Recibida')->since(),
                TextColumn::make('contact_name')->label('Cliente'),
                TextColumn::make('summary')->label('Pedido')->state(fn (ServiceRequest $record): string => $record->summary())->limit(50),
                TextColumn::make('locality')->label('Localidad'),
                TextColumn::make('urgency')->label('Urgencia')->badge(),
            ])
            ->paginated([5]);
    }
}
