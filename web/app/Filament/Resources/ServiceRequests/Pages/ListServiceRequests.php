<?php

namespace App\Filament\Resources\ServiceRequests\Pages;

use App\Enums\RequestStatus;
use App\Filament\Resources\ServiceRequests\ServiceRequestResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListServiceRequests extends ListRecords
{
    protected static string $resource = ServiceRequestResource::class;

    public function getTitle(): string
    {
        return ServiceRequestResource::getNavigationLabel();
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Cargar solicitud manual'),
        ];
    }

    public function getTabs(): array
    {
        $tabs = ['todas' => Tab::make('Todas')];

        foreach (RequestStatus::cases() as $status) {
            $tabs[$status->value] = Tab::make($status->getLabel())
                ->badge(ServiceRequestResource::getEloquentQuery()->where('status', $status)->count() ?: null)
                ->badgeColor($status->getColor())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status));
        }

        return $tabs;
    }
}
