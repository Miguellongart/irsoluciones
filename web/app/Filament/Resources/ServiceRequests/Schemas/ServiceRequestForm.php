<?php

namespace App\Filament\Resources\ServiceRequests\Schemas;

use App\Enums\BusinessNeed;
use App\Enums\PropertyType;
use App\Enums\RequestStatus;
use App\Enums\Segment;
use App\Enums\TimeSlot;
use App\Enums\Urgency;
use App\Filament\Resources\Clients\ClientResource;
use App\Models\ServiceRequest;
use App\Support\Phone;
use App\Support\ProviderMatcher;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class ServiceRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Pedido')
                    ->disabled(fn (): bool => ! self::isStaff())
                    ->columnSpan(2)
                    ->columns(2)
                    ->schema([
                        Select::make('services')
                            ->label('Servicios')
                            ->relationship('services', 'name')
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->live()
                            ->requiredWithout('categories')
                            ->columnSpanFull(),
                        Select::make('categories')
                            ->label('Consultas generales por rubro')
                            ->helperText('El cliente no encontró su servicio exacto dentro de estos rubros.')
                            ->relationship('categories', 'name')
                            ->multiple()
                            ->preload()
                            ->live()
                            ->columnSpanFull(),
                        Textarea::make('description')
                            ->label('Qué necesita')
                            ->required()
                            ->rows(4)
                            ->columnSpanFull(),
                        Select::make('segment')
                            ->label('Segmento')
                            ->options(Segment::class)
                            ->default(Segment::Hogar)
                            ->live()
                            ->required(),
                        Select::make('property_type')
                            ->label('Tipo de propiedad')
                            ->options(PropertyType::class)
                            ->required(),
                        TextInput::make('locality')
                            ->label('Localidad o barrio')
                            ->live(onBlur: true)
                            ->required(),
                        TextInput::make('address')
                            ->label('Dirección'),
                        ToggleButtons::make('urgency')
                            ->label('Urgencia')
                            ->options(Urgency::class)
                            ->inline()
                            ->required(),
                        DatePicker::make('preferred_date')
                            ->label('Fecha preferida'),
                        Select::make('time_slot')
                            ->label('Franja horaria')
                            ->options(TimeSlot::class),
                        Select::make('source')
                            ->label('Origen')
                            ->visible(fn (): bool => self::isStaff())
                            ->options([
                                'web' => 'Web',
                                'app' => 'App',
                                'whatsapp' => 'WhatsApp',
                                'telefono' => 'Teléfono',
                                'otro' => 'Otro',
                            ])
                            ->default('whatsapp'),
                        ViewEntry::make('photos')
                            ->label('Fotos del cliente')
                            ->view('filament.request-photos')
                            ->visible(fn (?ServiceRequest $record): bool => $record?->photos()->exists() ?? false)
                            ->columnSpanFull(),
                    ]),
                Section::make('Cliente')
                    ->disabled(fn (): bool => ! self::isStaff())
                    ->columnSpan(1)
                    ->schema([
                        TextEntry::make('client_link')
                            ->hiddenLabel()
                            ->visible(fn (?ServiceRequest $record): bool => self::isStaff() && $record?->client !== null)
                            ->state(fn (ServiceRequest $record): string => 'Ver ficha del cliente · '.$record->client->serviceRequests()->count().' solicitud(es)')
                            ->url(fn (ServiceRequest $record): string => ClientResource::getUrl('edit', ['record' => $record->client]))
                            ->icon('heroicon-o-user-circle')
                            ->color('primary'),
                        TextInput::make('contact_name')
                            ->label('Nombre')
                            ->required(),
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
                        TextInput::make('company_name')
                            ->label('Empresa / inmobiliaria')
                            ->visible(fn (Get $get): bool => in_array($get('segment') instanceof Segment ? $get('segment')->value : $get('segment'), ['empresa', 'inmobiliaria'], true)),
                        TextInput::make('contact_role')
                            ->label('Cargo')
                            ->visible(fn (Get $get): bool => in_array($get('segment') instanceof Segment ? $get('segment')->value : $get('segment'), ['empresa', 'inmobiliaria'], true)),
                        TextInput::make('properties_count')
                            ->label('Propiedades / locales')
                            ->numeric()
                            ->visible(fn (Get $get): bool => in_array($get('segment') instanceof Segment ? $get('segment')->value : $get('segment'), ['empresa', 'inmobiliaria'], true)),
                        Select::make('business_need')
                            ->label('Busca')
                            ->options(BusinessNeed::class)
                            ->visible(fn (Get $get): bool => in_array($get('segment') instanceof Segment ? $get('segment')->value : $get('segment'), ['empresa', 'inmobiliaria'], true)),
                        Hidden::make('privacy_accepted_at')
                            ->default(now()),
                    ]),
                Section::make('Gestión')
                    ->columnSpan(2)
                    ->columns(2)
                    ->schema([
                        ToggleButtons::make('status')
                            ->label('Estado')
                            ->options(RequestStatus::class)
                            ->default(RequestStatus::Nuevo)
                            ->inline()
                            ->live()
                            ->required()
                            ->disableOptionWhen(fn (string $value): bool => auth()->user()?->isTechnician() && ! in_array($value, [RequestStatus::Confirmado->value, RequestStatus::Cerrado->value], true))
                            ->helperText(fn (): ?string => auth()->user()?->isTechnician() ? 'Marcá «Cerrado» cuando termines el trabajo. Las novedades cargalas en el Historial.' : null)
                            ->columnSpanFull(),
                        TextInput::make('cancel_reason')
                            ->label('Motivo de cancelación')
                            ->visible(fn (Get $get): bool => $get('status') === RequestStatus::Cancelado || $get('status') === RequestStatus::Cancelado->value)
                            ->columnSpanFull(),
                        Select::make('provider_id')
                            ->label('Prestador asignado')
                            ->visible(fn (): bool => self::isStaff())
                            ->options(fn (Get $get): array => ProviderMatcher::options(
                                (array) $get('services'),
                                (array) $get('categories'),
                                $get('locality'),
                                $get('provider_id') ? (int) $get('provider_id') : null,
                            ))
                            ->helperText('Primero aparecen los que trabajan el rubro del pedido, ordenados por zona y verificación.')
                            ->searchable()
                            ->columnSpanFull(),
                        TextInput::make('quoted_amount')
                            ->label('Presupuesto enviado')
                            ->visible(fn (): bool => self::isStaff())
                            ->helperText('Si cargás el detalle del presupuesto, se calcula solo.')
                            ->numeric()
                            ->prefix('$'),
                        TextInput::make('final_amount')
                            ->label('Cobrado al cliente')
                            ->visible(fn (): bool => self::isStaff())
                            ->numeric()
                            ->prefix('$'),
                        TextInput::make('provider_cost')
                            ->label('Pagado al prestador')
                            ->numeric()
                            ->prefix('$')
                            ->visible(fn (): bool => auth()->user()?->canSeeFinancials() ?? false),
                        Textarea::make('admin_notes')
                            ->label('Notas internas / incidencias')
                            ->visible(fn (): bool => self::isStaff())
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
                Section::make('Detalle del presupuesto')
                    ->visible(fn (): bool => self::isStaff())
                    ->description('Opcional. Arma el presupuesto imprimible que se le envía al cliente.')
                    ->columnSpan(2)
                    ->collapsible()
                    ->schema([
                        Repeater::make('quote_items')
                            ->hiddenLabel()
                            ->addActionLabel('Agregar concepto')
                            ->defaultItems(0)
                            ->columns(3)
                            ->live()
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::syncQuoteTotal($get('quote_items'), $set, ''))
                            ->schema([
                                TextInput::make('concept')
                                    ->label('Concepto')
                                    ->placeholder('Ej.: Mano de obra, materiales, traslado')
                                    ->required()
                                    ->columnSpan(2),
                                TextInput::make('amount')
                                    ->label('Importe')
                                    ->numeric()
                                    ->prefix('$')
                                    ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (Get $get, Set $set) => self::syncQuoteTotal($get('../../quote_items'), $set, '../../')),
                            ]),
                        Textarea::make('quote_notes')
                            ->label('Observaciones del presupuesto')
                            ->helperText('Se imprimen en el presupuesto. Ej.: forma de pago, qué incluye, plazos.')
                            ->rows(3),
                    ]),
            ]);
    }

    /**
     * @param  array<array-key, array{concept?: string, amount?: mixed}>|null  $items
     */
    protected static function syncQuoteTotal(?array $items, Set $set, string $path): void
    {
        $amounts = collect($items ?? [])->pluck('amount')->filter(fn (mixed $amount): bool => is_numeric($amount));

        if ($amounts->isNotEmpty()) {
            $set($path.'quoted_amount', $amounts->sum());
        }
    }

    /**
     * Administración y operadores ven y editan todo. El técnico solo actualiza el estado;
     * el cliente solo consulta.
     */
    protected static function isStaff(): bool
    {
        return auth()->user()?->isStaff() ?? false;
    }
}
