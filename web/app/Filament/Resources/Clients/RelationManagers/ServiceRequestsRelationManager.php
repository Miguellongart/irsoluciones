<?php

namespace App\Filament\Resources\Clients\RelationManagers;

use App\Filament\Resources\ServiceRequests\ServiceRequestResource;
use App\Models\ServiceRequest;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ServiceRequestsRelationManager extends RelationManager
{
    protected static string $relationship = 'serviceRequests';

    protected static ?string $title = 'Solicitudes del cliente';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['services', 'categories', 'provider']))
            ->recordUrl(fn (ServiceRequest $record): string => ServiceRequestResource::getUrl('edit', ['record' => $record]))
            ->columns([
                TextColumn::make('code')->label('ID')->weight('bold'),
                TextColumn::make('created_at')->label('Fecha')->date('d/m/Y')->sortable(),
                TextColumn::make('summary')->label('Pedido')->state(fn (ServiceRequest $record): string => $record->summary())->limit(60)->wrap(),
                TextColumn::make('locality')->label('Localidad'),
                TextColumn::make('status')->label('Estado')->badge(),
                TextColumn::make('final_amount')->label('Cobrado')->money('ARS', locale: 'es_AR', decimalPlaces: 0)->placeholder('—'),
                TextColumn::make('provider.name')->label('Prestador')->placeholder('—'),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Gestionar')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (ServiceRequest $record): string => ServiceRequestResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}
