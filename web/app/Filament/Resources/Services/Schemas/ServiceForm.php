<?php

namespace App\Filament\Resources\Services\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ServiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Servicio')
                    ->columns(2)
                    ->schema([
                        Select::make('category_id')
                            ->label('Categoría')
                            ->relationship('category', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('name')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(255),
                        Textarea::make('description')
                            ->label('Descripción para el cliente')
                            ->columnSpanFull(),
                        Textarea::make('keywords')
                            ->label('Palabras de búsqueda')
                            ->helperText('Sinónimos propios de este servicio.')
                            ->columnSpanFull(),
                        Textarea::make('risk_warning')
                            ->label('Advertencia de seguridad específica')
                            ->helperText('Si está vacío se usa la advertencia de la categoría.')
                            ->columnSpanFull(),
                        TextInput::make('sort_order')
                            ->label('Orden')
                            ->numeric()
                            ->default(0),
                        Toggle::make('is_active')
                            ->label('Disponible')
                            ->helperText('Si está apagado, el cliente ve «Consultar disponibilidad» y no se promete el servicio.')
                            ->default(true),
                    ]),
            ]);
    }
}
