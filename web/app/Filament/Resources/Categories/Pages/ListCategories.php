<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Pages\ImportCatalog;
use App\Filament\Resources\Categories\CategoryResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListCategories extends ListRecords
{
    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('import')
                ->label('Importar listado')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('gray')
                ->url(ImportCatalog::getUrl())
                ->visible(ImportCatalog::canAccess()),
            CreateAction::make(),
        ];
    }
}
