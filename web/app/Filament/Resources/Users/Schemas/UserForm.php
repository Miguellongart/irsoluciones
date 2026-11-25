<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\UserRole;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Correo (para entrar al panel)')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true),
                        TextInput::make('password')
                            ->label('Contraseña')
                            ->password()
                            ->revealable()
                            ->rule(Password::min(10))
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText(fn (string $operation): ?string => $operation === 'edit' ? 'Dejala vacía para no cambiarla.' : 'Mínimo 10 caracteres.'),
                        Select::make('roles')
                            ->label('Rol')
                            ->relationship('roles', 'name')
                            ->getOptionLabelFromRecordUsing(fn (Model $role): string => UserRole::labelFor($role->name))
                            ->multiple()
                            ->preload()
                            ->live()
                            ->required()
                            ->disabled(fn (?User $record): bool => $record?->is(auth()->user()) ?? false)
                            ->helperText(fn (?User $record): string => $record?->is(auth()->user())
                                ? 'No podés cambiar tu propio rol.'
                                : 'Técnico: vinculalo a un prestador. Cliente: vinculalo a su ficha de cliente.'),
                        Select::make('provider_id')
                            ->label('Prestador (técnico)')
                            ->helperText('Va a ver solo los trabajos asignados a este prestador.')
                            ->relationship('provider', 'name')
                            ->searchable()
                            ->preload()
                            ->visible(fn (Get $get): bool => self::hasRole($get('roles'), UserRole::Tecnico))
                            ->required(fn (Get $get): bool => self::hasRole($get('roles'), UserRole::Tecnico)),
                        Select::make('client_id')
                            ->label('Cliente')
                            ->helperText('Va a ver solo los pedidos de este cliente.')
                            ->relationship('client', 'name')
                            ->getOptionLabelFromRecordUsing(fn (Model $client): string => trim($client->name.' · '.$client->phone))
                            ->searchable(['name', 'phone', 'email'])
                            ->preload()
                            ->visible(fn (Get $get): bool => self::hasRole($get('roles'), UserRole::Cliente))
                            ->required(fn (Get $get): bool => self::hasRole($get('roles'), UserRole::Cliente)),
                    ]),
            ]);
    }

    /**
     * @param  array<int, int|string>|null  $roleIds
     */
    protected static function hasRole(?array $roleIds, UserRole $role): bool
    {
        if (blank($roleIds)) {
            return false;
        }

        return Role::whereKey($roleIds)->where('name', $role->value)->exists();
    }
}
