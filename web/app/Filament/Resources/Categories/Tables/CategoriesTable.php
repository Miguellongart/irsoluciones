<?php

namespace App\Filament\Resources\Categories\Tables;

use App\Models\Category;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                IconColumn::make('icon')
                    ->label('')
                    ->icon(fn (Category $record): string => 'heroicon-o-'.($record->icon ?: 'wrench')),
                TextColumn::make('name')
                    ->label('Categoría')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('services_count')
                    ->label('Servicios cargados')
                    ->counts('services')
                    ->formatStateUsing(fn (int $state, Category $record): string => $record->expected_services ? "{$state} / {$record->expected_services}" : (string) $state)
                    ->badge()
                    ->color(fn (int $state, Category $record): string => $state >= $record->expected_services ? 'success' : 'warning'),
                ToggleColumn::make('is_active')
                    ->disabled(fn (): bool => ! auth()->user()?->can('Update:Category'))
                    ->label('Visible'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
