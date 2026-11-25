<?php

namespace App\Filament\Resources\Providers\Tables;

use App\Models\Provider;
use App\Support\Phone;
use App\Support\WhatsApp;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProvidersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Prestador')
                    ->description(fn (Provider $record): ?string => $record->business_name)
                    ->searchable(),
                TextColumn::make('categories.name')
                    ->label('Rubros')
                    ->badge()
                    ->limitList(2),
                TextColumn::make('phone')
                    ->label('Teléfono')
                    ->formatStateUsing(fn (?string $state): string => Phone::format($state))
                    ->searchable(),
                TextColumn::make('verification')
                    ->label('Verificación')
                    ->state(fn (Provider $record): string => $record->verificationProgress())
                    ->badge()
                    ->color(fn (Provider $record): string => $record->isFullyVerified() ? 'success' : 'warning'),
                TextColumn::make('service_requests_count')
                    ->label('Trabajos')
                    ->counts('serviceRequests'),
                ToggleColumn::make('is_active')
                    ->label('Disponible'),
            ])
            ->filters([
                SelectFilter::make('categories')
                    ->label('Rubro')
                    ->relationship('categories', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                Action::make('whatsapp')
                    ->label('WhatsApp')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('success')
                    ->url(fn (Provider $record): ?string => WhatsApp::link($record->phone), shouldOpenInNewTab: true),
                EditAction::make(),
            ]);
    }
}
