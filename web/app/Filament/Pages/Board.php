<?php

namespace App\Filament\Pages;

use App\Enums\RequestStatus;
use App\Filament\Resources\ServiceRequests\ServiceRequestResource;
use App\Models\ServiceRequest;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

/**
 * Tablero de solicitudes por estado. Las tarjetas se arrastran entre columnas
 * (o se mueven con el menú de cada tarjeta en el celular).
 */
class Board extends Page
{
    use HasPageShield;

    protected string $view = 'filament.pages.board';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedViewColumns;

    protected static string|UnitEnum|null $navigationGroup = 'Operación';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Tablero';

    protected static ?string $title = 'Tablero de solicitudes';

    protected static ?string $slug = 'tablero';

    /**
     * Días que siguen visibles las solicitudes cerradas o canceladas.
     */
    public const FINISHED_DAYS = 30;

    public function getSubheading(): ?string
    {
        return 'Arrastrá las tarjetas para cambiar el estado. Cerradas y canceladas: últimos '.self::FINISHED_DAYS.' días.';
    }

    public function moveTo(int $id, string $status): void
    {
        $target = RequestStatus::tryFrom($status);
        $serviceRequest = ServiceRequest::find($id);

        if (! $target || ! $serviceRequest || $serviceRequest->status === $target) {
            return;
        }

        match (true) {
            $target === RequestStatus::Cancelado => $this->mountAction('cancel', ['id' => $id]),
            $target === RequestStatus::Cotizado && $serviceRequest->quoted_amount === null => $this->mountAction('quote', ['id' => $id]),
            $target === RequestStatus::Cerrado => $this->mountAction('close', ['id' => $id]),
            default => $this->changeStatus($serviceRequest, ['status' => $target]),
        };
    }

    public function cancelAction(): Action
    {
        return Action::make('cancel')
            ->modalHeading('Cancelar solicitud')
            ->modalSubmitActionLabel('Cancelar solicitud')
            ->color('danger')
            ->schema([
                TextInput::make('cancel_reason')
                    ->label('Motivo')
                    ->helperText('Si dejó correo, el cliente lo recibe en el aviso.')
                    ->required(),
            ])
            ->action(fn (array $data, array $arguments) => $this->changeStatus(
                ServiceRequest::findOrFail($arguments['id']),
                ['status' => RequestStatus::Cancelado, 'cancel_reason' => $data['cancel_reason']],
            ));
    }

    public function quoteAction(): Action
    {
        return Action::make('quote')
            ->modalHeading('Monto del presupuesto')
            ->modalSubmitActionLabel('Marcar como cotizado')
            ->schema([
                TextInput::make('quoted_amount')
                    ->label('Presupuesto enviado')
                    ->helperText('Para el detalle por concepto, abrí la solicitud.')
                    ->numeric()
                    ->prefix('$')
                    ->required(),
            ])
            ->action(fn (array $data, array $arguments) => $this->changeStatus(
                ServiceRequest::findOrFail($arguments['id']),
                ['status' => RequestStatus::Cotizado, 'quoted_amount' => $data['quoted_amount']],
            ));
    }

    public function closeAction(): Action
    {
        return Action::make('close')
            ->modalHeading('Cerrar trabajo')
            ->modalDescription('Cargá los montos para que la rentabilidad sea exacta. Se pueden completar después.')
            ->modalSubmitActionLabel('Cerrar trabajo')
            ->color('success')
            ->fillForm(function (array $arguments): array {
                $serviceRequest = ServiceRequest::findOrFail($arguments['id']);

                return [
                    'final_amount' => $serviceRequest->final_amount ?? $serviceRequest->quoted_amount,
                    'provider_cost' => $serviceRequest->provider_cost,
                ];
            })
            ->schema([
                TextInput::make('final_amount')
                    ->label('Cobrado al cliente')
                    ->numeric()
                    ->prefix('$'),
                TextInput::make('provider_cost')
                    ->label('Pagado al prestador')
                    ->numeric()
                    ->prefix('$')
                    ->visible(fn (): bool => auth()->user()?->canSeeFinancials() ?? false),
            ])
            ->action(fn (array $data, array $arguments) => $this->changeStatus(
                ServiceRequest::findOrFail($arguments['id']),
                ['status' => RequestStatus::Cerrado, ...$data],
            ));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function changeStatus(ServiceRequest $serviceRequest, array $attributes): void
    {
        $serviceRequest->update($attributes);

        Notification::make()
            ->title("{$serviceRequest->code} → {$serviceRequest->status->getLabel()}")
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $finishedSince = now()->subDays(self::FINISHED_DAYS);

        /** @var Collection<string, Collection<int, ServiceRequest>> $requests */
        $requests = ServiceRequest::query()
            ->with(['services', 'categories', 'provider'])
            ->where(fn ($query) => $query
                ->whereIn('status', [RequestStatus::Nuevo, RequestStatus::Cotizado, RequestStatus::Confirmado])
                ->orWhere('updated_at', '>=', $finishedSince))
            ->orderByRaw("case when urgency = 'urgente' then 0 else 1 end")
            ->oldest()
            ->get()
            ->groupBy(fn (ServiceRequest $serviceRequest): string => $serviceRequest->status->value);

        return [
            'columns' => collect(RequestStatus::cases())->map(fn (RequestStatus $status): array => [
                'status' => $status,
                'requests' => $requests->get($status->value, collect()),
            ]),
            'editUrl' => fn (ServiceRequest $serviceRequest): string => ServiceRequestResource::getUrl('edit', ['record' => $serviceRequest]),
        ];
    }
}
