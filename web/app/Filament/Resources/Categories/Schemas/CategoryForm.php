<?php

namespace App\Filament\Resources\Categories\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Categoría')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Set $set, ?string $state, string $operation) => $operation === 'create' ? $set('slug', Str::slug((string) $state)) : null),
                        TextInput::make('slug')
                            ->label('URL')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        TextInput::make('icon')
                            ->label('Ícono (Heroicons)')
                            ->helperText('Nombre de heroicons.com, por ejemplo: wrench, bolt, fire.')
                            ->maxLength(60),
                        TextInput::make('sort_order')
                            ->label('Orden')
                            ->numeric()
                            ->default(0),
                        Textarea::make('description')
                            ->label('Descripción')
                            ->columnSpanFull(),
                        Textarea::make('keywords')
                            ->label('Palabras de búsqueda')
                            ->helperText('Sinónimos que usa la gente. Ej.: canilla grifo pérdida. Se aplican a todos los servicios de la categoría.')
                            ->columnSpanFull(),
                        Textarea::make('risk_warning')
                            ->label('Advertencia de seguridad')
                            ->helperText('Se muestra al cliente al elegir servicios de esta categoría.')
                            ->columnSpanFull(),
                        Toggle::make('is_active')
                            ->label('Visible en la web')
                            ->default(true),
                    ]),
            ]);
    }
}
