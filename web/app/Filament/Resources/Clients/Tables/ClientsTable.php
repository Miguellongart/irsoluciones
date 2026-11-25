<?php

namespace App\Filament\Resources\Clients\Tables;

use App\Enums\RequestStatus;
use App\Enums\Segment;
use App\Models\Client;
use App\Support\Phone;
use App\Support\WhatsApp;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ClientsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->withCount('serviceRequests')
                ->withSum(['serviceRequests as revenue' => fn (Builder $q) => $q->where('status', RequestStatus::Cerrado)], 'final_amount')
                ->withMax('serviceRequests as last_request_at', 'created_at'))
            ->defaultSort('last_request_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Cliente')
                    ->description(fn (Client $record): ?string => $record->company_name)
                    ->searchable(['name', 'company_name', 'email', 'phone']),
                TextColumn::make('phone')
                    ->label('Teléfono')
                    ->formatStateUsing(fn (?string $state): string => Phone::format($state))
                    ->copyable(),
                TextColumn::make('segment')
                    ->label('Segmento')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('service_requests_count')
                    ->label('Solicitudes')
                    ->sortable()
                    ->badge()
                    ->color(fn (int $state): string => $state > 1 ? 'success' : 'gray'),
                TextColumn::make('revenue')
                    ->label('Facturado')
                    ->money('ARS', locale: 'es_AR', decimalPlaces: 0)
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('last_request_at')
                    ->label('Última solicitud')
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('segment')
                    ->label('Segmento')
                    ->options(Segment::class),
                TernaryFilter::make('recurrent')
                    ->label('Recurrentes')
                    ->placeholder('Todos')
                    ->trueLabel('Con más de una solicitud')
                    ->falseLabel('Con una sola solicitud')
                    ->queries(
                        true: fn (Builder $query) => $query->has('serviceRequests', '>', 1),
                        false: fn (Builder $query) => $query->has('serviceRequests', '=', 1),
                    ),
            ])
            ->recordActions([
                Action::make('whatsapp')
                    ->label('WhatsApp')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('success')
                    ->url(fn (Client $record): ?string => WhatsApp::link($record->phone), shouldOpenInNewTab: true),
                EditAction::make()->label('Ver ficha'),
            ]);
    }
}
