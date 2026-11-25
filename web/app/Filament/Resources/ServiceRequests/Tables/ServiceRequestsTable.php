<?php

namespace App\Filament\Resources\ServiceRequests\Tables;

use App\Enums\RequestStatus;
use App\Enums\Segment;
use App\Enums\Urgency;
use App\Models\ServiceRequest;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class ServiceRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['services', 'categories', 'provider']))
            ->columns([
                TextColumn::make('code')
                    ->label('ID')
                    ->searchable()
                    ->copyable()
                    ->weight('bold'),
                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('contact_name')
                    ->label('Cliente')
                    ->description(fn (ServiceRequest $record): string => trim(($record->company_name ? $record->company_name.' · ' : '').$record->locality))
                    ->searchable(['contact_name', 'phone', 'email', 'locality']),
                TextColumn::make('segment')
                    ->label('Segmento')
                    ->badge()
                    ->color('gray')
                    ->toggleable(),
                TextColumn::make('summary')
                    ->label('Pedido')
                    ->state(fn (ServiceRequest $record): string => $record->summary())
                    ->limit(60)
                    ->wrap(),
                TextColumn::make('urgency')
                    ->label('Urgencia')
                    ->badge(),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge(),
                TextColumn::make('provider.name')
                    ->label('Prestador')
                    ->placeholder('Sin asignar')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options(RequestStatus::class),
                SelectFilter::make('segment')
                    ->label('Segmento')
                    ->options(Segment::class),
                SelectFilter::make('urgency')
                    ->label('Urgencia')
                    ->options(Urgency::class),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('whatsapp')
                    ->label('WhatsApp')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('success')
                    ->visible(fn (): bool => auth()->user()->isStaff())
                    ->url(fn (ServiceRequest $record): string => route('admin.whatsapp', [$record, 'contacto']), shouldOpenInNewTab: true),
                EditAction::make()->label('Gestionar'),
                ViewAction::make()
                    ->label('Ver')
                    ->hidden(fn (ServiceRequest $record): bool => auth()->user()->can('update', $record)),
            ]);
    }
}
