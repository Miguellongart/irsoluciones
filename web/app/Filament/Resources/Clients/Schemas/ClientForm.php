<?php

namespace App\Filament\Resources\Clients\Schemas;

use App\Enums\Segment;
use App\Models\Client;
use App\Support\Phone;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Number;

class ClientForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Datos del cliente')
                    ->columnSpan(2)
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nombre')
                            ->required(),
                        TextInput::make('phone')
                            ->label('Teléfono')
                            ->disabled()
                            ->formatStateUsing(fn (?string $state): string => Phone::format($state))
                            ->helperText('Identifica al cliente: no se edita.'),
                        TextInput::make('email')
                            ->label('Correo')
                            ->email(),
                        Select::make('segment')
                            ->label('Segmento')
                            ->options(Segment::class)
                            ->required(),
                        TextInput::make('company_name')
                            ->label('Empresa / inmobiliaria'),
                        Textarea::make('notes')
                            ->label('Notas internas')
                            ->placeholder('Preferencias, forma de pago, cómo llegar…')
                            ->columnSpanFull(),
                    ]),
                Section::make('Resumen')
                    ->columnSpan(1)
                    ->schema([
                        TextEntry::make('requests')
                            ->label('Solicitudes')
                            ->state(fn (Client $record): int => $record->serviceRequests()->count()),
                        TextEntry::make('revenue')
                            ->label('Facturado (trabajos cerrados)')
                            ->state(fn (Client $record): string => Number::currency($record->closedRevenue(), 'ARS', 'es_AR', 0)),
                        TextEntry::make('created_at')
                            ->label('Cliente desde')
                            ->date('d/m/Y'),
                    ]),
            ]);
    }
}
