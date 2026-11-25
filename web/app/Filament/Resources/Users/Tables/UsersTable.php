<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\UserRole;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('email')
                    ->label('Correo')
                    ->searchable(),
                TextColumn::make('roles.name')
                    ->label('Rol')
                    ->formatStateUsing(fn (string $state): string => UserRole::labelFor($state))
                    ->badge()
                    ->color('gray'),
                TextColumn::make('link')
                    ->label('Vinculado a')
                    ->state(fn ($record): ?string => $record->provider?->name ?? $record->client?->name)
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label('Alta')
                    ->date('d/m/Y'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
