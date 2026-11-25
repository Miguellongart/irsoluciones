<?php

namespace App\Filament\Resources\ServiceRequests\Pages;

use App\Filament\Resources\ServiceRequests\ServiceRequestResource;
use App\Models\ServiceRequest;
use App\Support\WhatsAppTemplates;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditServiceRequest extends EditRecord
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

        return 'Recibida el '.$record->created_at->format('d/m/Y \a \l\a\s H:i').' · origen: '.$record->source;
    }

    protected function getHeaderActions(): array
    {
        /** @var ServiceRequest $record */
        $record = $this->getRecord();

        $whatsappActions = collect(WhatsAppTemplates::for($record))
            ->map(fn (array $template, string $key): Action => Action::make('wa_'.$key)
                ->label($template['label'])
                ->icon($template['icon'])
                ->url(route('admin.whatsapp', [$record, $key]), shouldOpenInNewTab: true))
            ->values()
            ->all();

        return [
            Action::make('quote')
                ->label('Presupuesto')
                ->icon('heroicon-o-document-text')
                ->color('gray')
                ->visible($record->hasQuote())
                ->url(route('orders.quote', $record->public_token), shouldOpenInNewTab: true),
            ActionGroup::make($whatsappActions)
                ->label('WhatsApp')
                ->icon('heroicon-o-chat-bubble-left-right')
                ->color('success')
                ->button()
                ->visible(fn (): bool => auth()->user()->isStaff()),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    /**
     * Recarga la página al guardar para que los botones de WhatsApp y el historial
     * reflejen el nuevo estado, presupuesto o prestador.
     */
    protected function getRedirectUrl(): ?string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
