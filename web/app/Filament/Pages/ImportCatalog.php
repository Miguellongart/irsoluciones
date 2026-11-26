<?php

namespace App\Filament\Pages;

use App\Models\Category;
use App\Support\CatalogImport;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * Carga de categorías y servicios desde el listado de la administradora (ver App\Support\CatalogImport).
 *
 * @property-read Schema $form
 */
class ImportCatalog extends Page
{
    protected string $view = 'filament.pages.import-catalog';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static string|UnitEnum|null $navigationGroup = 'Catálogo';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Importar listado';

    protected static ?string $title = 'Importar categorías y servicios';

    protected static ?string $slug = 'importar-catalogo';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * Listado leído y pendiente de confirmar.
     *
     * @var array<string, array{name: string, services: array<string, array{name: string, description: ?string, keywords: ?string}>}>
     */
    public array $parsed = [];

    /**
     * @var array{categories: array<int, array{name: string, exists: bool, new: array<int, string>, existing: array<int, string>}>, new_categories: int, new_services: int, existing_services: int}|null
     */
    public ?array $preview = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('create', Category::class) ?? false;
    }

    public function getSubheading(): ?string
    {
        return 'Subí tu listado en Excel, CSV o PDF, o pegalo como texto. Antes de guardar vas a ver qué se agrega; lo que ya existe no se duplica ni se modifica.';
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('template')
                ->label('Descargar planilla de ejemplo')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action(fn (): StreamedResponse => response()->streamDownload(
                    function (): void {
                        echo CatalogImport::templateCsv();
                    },
                    'planilla-servicios-ir-soluciones.csv',
                    ['Content-Type' => 'text/csv; charset=UTF-8'],
                )),
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Subir un archivo')
                    ->description('Excel o CSV: una columna «Categoría» y otra «Servicio» (pueden sumar «Descripción» y «Palabras clave»). PDF o texto: cada categoría en una línea y sus servicios debajo, con guiones o viñetas.')
                    ->schema([
                        FileUpload::make('file')
                            ->hiddenLabel()
                            ->storeFiles(false)
                            ->maxSize(5120)
                            ->rules(['extensions:xlsx,ods,csv,pdf,txt'])
                            ->validationMessages(['extensions' => 'Usá un archivo Excel (.xlsx), .ods, .csv, .pdf o .txt.'])
                            ->helperText('Hasta 5 MB. Se lee solo la primera hoja de la planilla.'),
                    ]),
                Section::make('O pegar el listado')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        Textarea::make('text')
                            ->hiddenLabel()
                            ->rows(12)
                            ->placeholder("Plomería y sanitarios\n- Cambio de canilla\n- Destapación de inodoro\n\nElectricidad\n- Colocación de ventilador de techo"),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('review')
                ->footer([
                    Actions::make([
                        Action::make('review')->label('Revisar listado')->submit('review'),
                    ]),
                ]),
        ]);
    }

    public function review(): void
    {
        $data = $this->form->getState();
        $file = $data['file'] ?? null;

        try {
            if ($file instanceof TemporaryUploadedFile) {
                $catalog = CatalogImport::parseFile($file->getRealPath(), $file->getClientOriginalExtension());
            } elseif (filled($data['text'] ?? null)) {
                $catalog = CatalogImport::parseText($data['text']);
            } else {
                throw new RuntimeException('Subí un archivo o pegá el listado.');
            }
        } catch (RuntimeException $exception) {
            $this->resetPreview();
            Notification::make()->danger()->title('No se pudo leer el listado')->body($exception->getMessage())->send();

            return;
        }

        if ($catalog === []) {
            $this->resetPreview();
            Notification::make()->warning()->title('No encontramos categorías en el listado')
                ->body('Revisá que cada categoría esté en su propia línea (o en la columna «Categoría») y los servicios debajo. Podés descargar la planilla de ejemplo.')
                ->send();

            return;
        }

        $this->parsed = $catalog;
        $this->preview = CatalogImport::preview($catalog);
    }

    public function import(): void
    {
        if ($this->parsed === []) {
            return;
        }

        $created = CatalogImport::import($this->parsed);

        Notification::make()
            ->success()
            ->title('Listado importado')
            ->body("Se crearon {$created['categories']} categorías y {$created['services']} servicios. Ya se ven en la web; podés editarlos o desactivarlos desde Catálogo.")
            ->send();

        $this->resetPreview();
        $this->form->fill();
    }

    public function resetPreview(): void
    {
        $this->parsed = [];
        $this->preview = null;
    }
}
