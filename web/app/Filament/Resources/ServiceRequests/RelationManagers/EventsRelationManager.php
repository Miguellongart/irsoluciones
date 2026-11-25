<?php

namespace App\Filament\Resources\ServiceRequests\RelationManagers;

use App\Enums\EventType;
use App\Models\RequestEvent;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class EventsRelationManager extends RelationManager
{
    protected static string $relationship = 'events';

    protected static ?string $title = 'Historial';

    protected static ?string $modelLabel = 'registro';

    /**
     * El historial es interno: lo ven el equipo y el técnico asignado, no el cliente.
     */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $user = auth()->user();

        return ($user?->isStaff() || $user?->isTechnician()) && parent::canViewForRecord($ownerRecord, $pageClass);
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        $incidents = $ownerRecord->events()->where('type', EventType::Incidencia)->count();

        return $incidents > 0 ? (string) $incidents : null;
    }

    public static function getBadgeColor(Model $ownerRecord, string $pageClass): ?string
    {
        return 'danger';
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                ToggleButtons::make('type')
                    ->label('Tipo')
                    ->options([
                        EventType::Nota->value => EventType::Nota->getLabel(),
                        EventType::Incidencia->value => EventType::Incidencia->getLabel(),
                    ])
                    ->icons([
                        EventType::Nota->value => EventType::Nota->getIcon(),
                        EventType::Incidencia->value => EventType::Incidencia->getIcon(),
                    ])
                    ->colors([
                        EventType::Nota->value => 'gray',
                        EventType::Incidencia->value => 'danger',
                    ])
                    ->default(EventType::Nota->value)
                    ->inline()
                    ->required(),
                Textarea::make('body')
                    ->label('Detalle')
                    ->placeholder('Ej.: el prestador llegó 1 h tarde; el cliente pidió cambiar el horario…')
                    ->required()
                    ->rows(3),
            ])
            ->columns(1);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->paginated([10, 25])
            ->columns([
                TextColumn::make('type')
                    ->label('Evento')
                    ->badge(),
                TextColumn::make('detail')
                    ->label('Detalle')
                    ->state(fn (RequestEvent $record): ?string => $this->describe($record))
                    ->wrap(),
                TextColumn::make('user.name')
                    ->label('Por')
                    ->placeholder('Cliente / sistema'),
                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i'),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Tipo')
                    ->options(EventType::class),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Agregar nota o incidencia')
                    ->modalHeading('Agregar al historial'),
            ]);
    }

    private function describe(RequestEvent $event): ?string
    {
        if ($event->type === EventType::Estado) {
            $change = ($event->from_status?->getLabel() ?? '—').' → '.$event->to_status?->getLabel();

            return $event->body ? "{$change} · {$event->body}" : $change;
        }

        return $event->body;
    }
}
