<?php

namespace Tests\Feature;

use App\Filament\Pages\ImportCatalog;
use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use App\Support\CatalogImport;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class CatalogImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CatalogSeeder::class, RolesSeeder::class]);
    }

    public function test_excel_file_with_headers_is_previewed_then_imported_without_duplicates(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'irs').'.xlsx';
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(['Categoría', 'Servicio', 'Palabras clave']));
        $writer->addRow(Row::fromValues(['Electricidad', 'Electricista a domicilio', '']));
        $writer->addRow(Row::fromValues(['Electricidad', 'Colocación de ventilador de techo', 'ventilador']));
        $writer->addRow(Row::fromValues(['Vidriería', 'Cambio de vidrio', 'vidrio roto']));
        $writer->addRow(Row::fromValues(['', 'Espejos a medida', '']));
        $writer->close();

        $this->actingAs(User::factory()->create());

        $page = Livewire::test(ImportCatalog::class)
            ->set('data.file', UploadedFile::fake()->createWithContent('listado.xlsx', file_get_contents($path)))
            ->call('review')
            ->assertSee('Categoría nueva')
            ->assertSee('Espejos a medida')
            ->assertSet('preview.new_categories', 1)
            ->assertSet('preview.new_services', 3)
            ->assertSet('preview.existing_services', 1);

        $this->assertDatabaseMissing('categories', ['slug' => 'vidrieria']);

        $page->call('import')->assertNotified('Listado importado')->assertSet('preview', null);

        $glass = Category::where('slug', 'vidrieria')->firstOrFail();
        $this->assertSame(['Cambio de vidrio', 'Espejos a medida'], $glass->services()->orderBy('sort_order')->pluck('name')->all());
        $this->assertSame('ventilador', Service::where('name', 'Colocación de ventilador de techo')->value('keywords'));
        $this->assertSame(1, Service::where('name', 'Electricista a domicilio')->count());

        $this->get(route('services.category', $glass))->assertOk()->assertSee('Cambio de vidrio');
    }

    public function test_spanish_excel_csv_with_semicolons_and_windows_encoding_is_read(): void
    {
        $csv = mb_convert_encoding("Rubro;Trabajo\nPlomería y sanitarios;Cambio de canilla\nPlomería y sanitarios;Colocación de termotanque\n", 'Windows-1252', 'UTF-8');
        $path = tempnam(sys_get_temp_dir(), 'irs');
        file_put_contents($path, $csv);

        $catalog = CatalogImport::parseFile($path, 'csv');

        $this->assertSame('Plomería y sanitarios', $catalog['plomeria-y-sanitarios']['name']);
        $this->assertSame(['Cambio de canilla', 'Colocación de termotanque'], array_column($catalog['plomeria-y-sanitarios']['services'], 'name'));
    }

    public function test_pasted_list_with_bullets_numbers_and_counts_is_understood(): void
    {
        $catalog = CatalogImport::parseText(<<<'TEXT'
            1. Vidriería y espejos (3)
            - Cambio de vidrio
            • Espejos a medida
              Mamparas de baño

            Categoría 2: Toldos
            * Colocación de toldos
            TEXT);

        $this->assertSame(['vidrieria-y-espejos', 'toldos'], array_keys($catalog));
        $this->assertSame(['Cambio de vidrio', 'Espejos a medida', 'Mamparas de baño'], array_column($catalog['vidrieria-y-espejos']['services'], 'name'));
        $this->assertSame(['Colocación de toldos'], array_column($catalog['toldos']['services'], 'name'));
    }

    public function test_list_without_bullets_uses_colons_or_capitals_for_categories(): void
    {
        $catalog = CatalogImport::parseText("VIDRIERÍA\nCambio de vidrio\nEspejos a medida\nToldos:\nColocación de toldos");

        $this->assertSame(['Vidriería', 'Toldos'], array_column($catalog, 'name'));
        $this->assertCount(2, $catalog['vidrieria']['services']);
    }

    public function test_pdf_listing_is_read(): void
    {
        if (! is_executable('/usr/bin/pdftotext')) {
            $this->markTestSkipped('pdftotext no está instalado.');
        }

        // PDF mínimo con texto, generado a mano para no depender de otra librería.
        $content = 'BT /F1 12 Tf 50 750 Td (Vidrieria:) Tj 0 -16 Td (- Cambio de vidrio) Tj 0 -16 Td (- Espejos a medida) Tj ET';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($content)." >>\nstream\n{$content}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n{$object}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= 'xref
0 '.(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= 'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";

        $path = tempnam(sys_get_temp_dir(), 'irs');
        file_put_contents($path, $pdf);

        $catalog = CatalogImport::parseFile($path, 'pdf');

        $this->assertSame(['Cambio de vidrio', 'Espejos a medida'], array_column($catalog['vidrieria']['services'], 'name'));
    }

    public function test_unreadable_list_shows_a_warning_and_imports_nothing(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ImportCatalog::class)
            ->set('data.text', "cambio de vidrio\nespejos")
            ->call('review')
            ->assertNotified('No encontramos categorías en el listado')
            ->assertSet('preview', null);
    }

    public function test_only_catalog_managers_can_import(): void
    {
        $this->actingAs(User::factory()->create())->get(ImportCatalog::getUrl())->assertOk();
        $this->actingAs(User::factory()->operator()->create())->get(ImportCatalog::getUrl())->assertForbidden();
    }
}
