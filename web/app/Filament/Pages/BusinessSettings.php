<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Support\BusinessInfo;
use App\Support\Phone;
use App\Support\WhatsApp;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * WhatsApp, contacto y redes sociales que muestra la web pública y la app.
 *
 * @property-read Schema $form
 */
class BusinessSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = 'Configuración';

    protected static ?string $navigationLabel = 'Datos del negocio';

    protected static ?string $title = 'Datos del negocio';

    protected static ?string $slug = 'datos-del-negocio';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isAdmin();
    }

    public function getSubheading(): ?string
    {
        return 'Lo que cargues acá se ve en la web y en la app. Si dejás un campo vacío, ese botón o enlace se oculta.';
    }

    public function mount(): void
    {
        $this->form->fill(BusinessInfo::current());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('WhatsApp')
                    ->description('El número al que escriben los clientes desde la web, la app y el presupuesto.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('whatsapp')
                            ->label('Número')
                            ->tel()
                            ->placeholder('11 2345-6789')
                            ->helperText('Con código de área, sin 0 ni 15. También acepta +54 9 11…')
                            ->rules([
                                fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                    if (filled($value) && Phone::normalize($value) === null) {
                                        $fail('No parece un celular argentino válido. Ejemplo: 11 2345-6789.');
                                    }
                                },
                            ])
                            ->live(onBlur: true),
                        Toggle::make('whatsapp_button')
                            ->label('Mostrar el botón flotante en la web')
                            ->helperText('El botón verde abajo a la derecha. No aparece mientras el cliente arma el pedido.')
                            ->inline(false),
                        Textarea::make('whatsapp_message')
                            ->label('Mensaje que llega escrito')
                            ->placeholder('Hola, tengo una consulta.')
                            ->helperText(fn (Get $get): string => ($link = WhatsApp::link($get('whatsapp'), (string) $get('whatsapp_message')))
                                ? 'Vista previa del enlace: '.$link
                                : 'El cliente lo puede cambiar antes de enviarlo.')
                            ->rows(2)
                            ->maxLength(300)
                            ->live(onBlur: true)
                            ->columnSpanFull(),
                    ]),
                Section::make('Contacto')
                    ->columns(2)
                    ->schema([
                        TextInput::make('email')
                            ->label('Correo')
                            ->email()
                            ->maxLength(150),
                        TextInput::make('hours')
                            ->label('Horario de atención')
                            ->placeholder('Lunes a viernes de 8 a 18 h')
                            ->maxLength(150),
                        TextInput::make('coverage')
                            ->label('Zonas de cobertura')
                            ->placeholder('CABA y GBA norte')
                            ->maxLength(250)
                            ->columnSpanFull(),
                    ]),
                Section::make('Redes sociales')
                    ->description('Se muestran en el pie de la web y en Ayuda. Pegá el enlace completo del perfil.')
                    ->columns(2)
                    ->schema(collect(BusinessInfo::SOCIAL_NETWORKS)
                        ->map(fn (string $label, string $network): TextInput => TextInput::make('social_'.$network)
                            ->label($label)
                            ->url()
                            ->placeholder('https://')
                            ->maxLength(250))
                        ->values()
                        ->all()),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Guardar')->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        BusinessInfo::save($this->form->getState());

        Notification::make()
            ->success()
            ->title('Datos del negocio guardados')
            ->send();
    }
}
