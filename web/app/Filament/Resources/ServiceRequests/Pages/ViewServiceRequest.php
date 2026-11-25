<?php

namespace App\Filament\Resources\ServiceRequests\Pages;

use App\Filament\Resources\ServiceRequests\ServiceRequestResource;
use App\Models\ServiceRequest;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

/**
 * Vista de solo lectura (la usan los clientes y quien no tenga permiso para editar).
 */
class ViewServiceRequest extends ViewRecord
{
    protected static string $resource = ServiceRequestResource::class;

    public function getTitle(): string
    {
        /** @var ServiceRequest $record */
        $record = $this->getRecord();

        return "Solicitud {$record->code}";
    }

    public function getSubheading(): ?string
    {
        /** @var ServiceRequest $record */
        $record = $this->getRecord();

        return 'Estado: '.$record->status->getLabel().' · recibida el '.$record->created_at->format('d/m/Y');
    }

    protected function getHeaderActions(): array
    {
        /** @var ServiceRequest $record */
        $record = $this->getRecord();

        return [
            Action::make('quote')
                ->label('Ver presupuesto')
                ->icon('heroicon-o-document-text')
                ->visible($record->hasQuote())
                ->url(route('orders.quote', $record->public_token), shouldOpenInNewTab: true),
            EditAction::make(),
        ];
    }
}
