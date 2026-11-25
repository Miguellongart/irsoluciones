<?php

namespace App\Filament\Resources\LoginAttempts\Tables;

use App\Models\LoginAttempt;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LoginAttemptsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->paginated([25, 50])
            ->columns([
                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),
                TextColumn::make('result')
                    ->label('Resultado')
                    ->state(fn (LoginAttempt $record): string => match (true) {
                        $record->locked => 'Bloqueada',
                        $record->successful => 'Ingreso',
                        default => 'Fallido',
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Ingreso' => 'success',
                        'Bloqueada' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('email')
                    ->label('Correo')
                    ->searchable(),
                TextColumn::make('ip')
                    ->label('IP')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('user_agent')
                    ->label('Navegador')
                    ->limit(40)
                    ->tooltip(fn (LoginAttempt $record): ?string => $record->user_agent)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('successful')
                    ->label('Resultado')
                    ->trueLabel('Ingresos')
                    ->falseLabel('Fallidos'),
                Filter::make('locked')
                    ->label('Solo bloqueos')
                    ->query(fn (Builder $query): Builder => $query->where('locked', true)),
            ]);
    }
}
