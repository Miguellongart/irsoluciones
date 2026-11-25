<?php

namespace App\Filament\Resources\Providers\Schemas;

use App\Enums\ProviderCheck;
use App\Support\Phone;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProviderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Datos del prestador')
                    ->columnSpan(2)
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nombre y apellido')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('business_name')
                            ->label('Razón social / nombre comercial')
                            ->maxLength(255),
                        TextInput::make('cuit')
                            ->label('CUIT')
                            ->mask('99-99999999-9')
                            ->maxLength(13),
                        TextInput::make('phone')
                            ->label('Teléfono / WhatsApp')
                            ->tel()
                            ->required()
                            ->helperText('Se guarda en formato internacional para WhatsApp.')
                            ->rule(fn () => function (string $attribute, mixed $value, \Closure $fail): void {
                                if (Phone::normalize($value) === null) {
                                    $fail('Incluí el código de área. Ej.: 11 2345-6789.');
                                }
                            }),
                        TextInput::make('email')
                            ->label('Correo')
                            ->email(),
                        Select::make('categories')
                            ->label('Rubros')
                            ->relationship('categories', 'name')
                            ->multiple()
                            ->preload(),
                        Textarea::make('coverage_zones')
                            ->label('Zonas de cobertura')
                            ->columnSpanFull(),
                        Textarea::make('notes')
                            ->label('Notas internas')
                            ->columnSpanFull(),
                        Toggle::make('is_active')
                            ->label('Disponible para asignar')
                            ->default(true),
                    ]),
                Section::make('Ficha de verificación')
                    ->description('Completá los 8 puntos antes de asignarle trabajos.')
                    ->columnSpan(1)
                    ->schema([
                        CheckboxList::make('verification_checks')
                            ->hiddenLabel()
                            ->options(ProviderCheck::class),
                    ]),
            ]);
    }
}
