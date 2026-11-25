<?php

namespace App\Filament\Resources\Clients\Pages;

use App\Filament\Resources\Clients\ClientResource;
use Filament\Resources\Pages\ListRecords;

class ListClients extends ListRecords
{
    protected static string $resource = ClientResource::class;

    public function getSubheading(): ?string
    {
        return 'Se crean solos con cada solicitud, agrupados por teléfono.';
    }
}
