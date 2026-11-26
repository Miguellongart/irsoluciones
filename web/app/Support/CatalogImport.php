<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Service;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use OpenSpout\Reader\ODS\Reader as OdsReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use RuntimeException;
use Throwable;

/**
 * Carga categorías y servicios desde el listado de la administradora (Excel, CSV, PDF o texto pegado).
 *
 * Nunca guarda nada sin una vista previa: primero se lee el archivo (parse*), se compara con lo que ya existe
 * (preview) y recién al confirmar se crea lo nuevo (import). No duplica ni pisa servicios existentes.
 *
 * Formatos que entiende:
 * - Planilla con columnas «Categoría» y «Servicio» (opcionales «Descripción» y «Palabras clave»).
 *   Sin encabezado, toma la columna A como categoría y la B como servicio. Si la categoría queda vacía,
 *   usa la de la fila anterior (celdas combinadas).
 * - Texto o PDF con la categoría en una línea y sus servicios debajo, con viñetas (-, •, *) o sangría.
 *   Sin viñetas, es categoría la línea que termina en «:» o está toda en mayúsculas.
 */
class CatalogImport
{
    public const MAX_SERVICES = 2000;

    private const BULLET = '/^\s*[-•*·–—▪●○◦►✓]\s*/u';

    /**
     * @return array<string, array{name: string, services: array<string, array{name: string, description: ?string, keywords: ?string}>}>
     */
    public static function parseFile(string $path, string $extension): array
    {
        return match (Str::lower($extension)) {
            'xlsx' => self::parseRows(self::readSpreadsheet(new XlsxReader, $path)),
            'ods' => self::parseRows(self::readSpreadsheet(new OdsReader, $path)),
            'csv' => self::parseRows(self::readCsv($path)),
            'pdf' => self::parseText(self::readPdf($path)),
            'txt' => self::parseText(self::toUtf8((string) file_get_contents($path))),
            default => throw new RuntimeException('Formato no admitido. Usá Excel (.xlsx), .ods, .csv, .pdf o .txt.'),
        };
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     * @return array<string, array{name: string, services: array<string, array{name: string, description: ?string, keywords: ?string}>}>
     */
    public static function parseRows(array $rows): array
    {
        $rows = array_values(array_filter($rows, fn (array $row): bool => implode('', $row) !== ''));

        if ($rows === []) {
            return [];
        }

        $columns = self::detectColumns($rows[0]);

        if ($columns !== null) {
            array_shift($rows);
        } else {
            $filledColumns = max(array_map(fn (array $row): int => count(array_filter($row, fn (string $cell): bool => $cell !== '')), $rows));

            // Una sola columna: es un listado escrito, se lee como texto.
            if ($filledColumns < 2) {
                return self::parseText(implode("\n", array_map(fn (array $row): string => implode(' ', $row), $rows)));
            }

            $columns = ['category' => 0, 'service' => 1, 'description' => null, 'keywords' => null];
        }

        $catalog = [];
        $category = null;

        foreach ($rows as $row) {
            $category = self::cleanName($row[$columns['category']] ?? '') ?: $category;
            $service = self::cleanName($row[$columns['service']] ?? '');

            if ($category === null) {
                continue;
            }

            self::add($catalog, $category, $service, [
                'description' => $columns['description'] !== null ? ($row[$columns['description']] ?? null) : null,
                'keywords' => $columns['keywords'] !== null ? ($row[$columns['keywords']] ?? null) : null,
            ]);
        }

        return $catalog;
    }

    /**
     * @return array<string, array{name: string, services: array<string, array{name: string, description: ?string, keywords: ?string}>}>
     */
    public static function parseText(string $text): array
    {
        $lines = array_values(array_filter(
            array_map(fn (string $line): string => rtrim(str_replace("\u{00A0}", ' ', $line)), preg_split('/\R/u', $text) ?: []),
            fn (string $line): bool => trim($line) !== '',
        ));

        // Filas copiadas de una planilla (separadas por tabulación): Categoría ⇥ Servicio.
        if ($lines !== [] && count(array_filter($lines, fn (string $line): bool => str_contains($line, "\t"))) > count($lines) / 2) {
            return self::parseRows(array_map(fn (string $line): array => array_map('trim', explode("\t", $line)), $lines));
        }

        $hasBullets = (bool) array_filter($lines, fn (string $line): bool => (bool) preg_match(self::BULLET, $line) || (bool) preg_match('/^\s{2,}\S/u', $line));

        $catalog = [];
        $category = null;

        foreach ($lines as $line) {
            $isService = $hasBullets
                ? preg_match(self::BULLET, $line) || preg_match('/^\s{2,}\S/u', $line)
                : ! self::looksLikeCategory($line);

            $name = self::cleanName($line);

            if ($name === null) {
                continue;
            }

            if (! $isService) {
                $category = $name;
                self::add($catalog, $category, null);
            } elseif ($category !== null) {
                self::add($catalog, $category, $name);
            }
        }

        return $catalog;
    }

    /**
     * Compara el listado con el catálogo actual.
     *
     * @param  array<string, array{name: string, services: array<string, array{name: string, description: ?string, keywords: ?string}>}>  $catalog
     * @return array{categories: array<int, array{name: string, exists: bool, new: array<int, string>, existing: array<int, string>}>, new_categories: int, new_services: int, existing_services: int}
     */
    public static function preview(array $catalog): array
    {
        $existingCategories = Category::query()->get(['id', 'name', 'slug'])->keyBy('slug');
        $result = ['categories' => [], 'new_categories' => 0, 'new_services' => 0, 'existing_services' => 0];

        foreach ($catalog as $slug => $data) {
            $category = $existingCategories->get($slug);
            $known = $category ? self::existingServiceKeys($category) : [];
            $new = [];
            $existing = [];

            foreach ($data['services'] as $key => $service) {
                if (isset($known[$key])) {
                    $existing[] = $service['name'];
                } else {
                    $new[] = $service['name'];
                }
            }

            $result['categories'][] = ['name' => $category?->name ?? $data['name'], 'exists' => $category !== null, 'new' => $new, 'existing' => $existing];
            $result['new_categories'] += $category ? 0 : 1;
            $result['new_services'] += count($new);
            $result['existing_services'] += count($existing);
        }

        return $result;
    }

    /**
     * Crea las categorías y servicios nuevos. Lo que ya existe no se toca.
     *
     * @param  array<string, array{name: string, services: array<string, array{name: string, description: ?string, keywords: ?string}>}>  $catalog
     * @return array{categories: int, services: int}
     */
    public static function import(array $catalog): array
    {
        return DB::transaction(function () use ($catalog): array {
            $created = ['categories' => 0, 'services' => 0];
            $nextCategoryOrder = (int) Category::max('sort_order') + 1;

            foreach ($catalog as $slug => $data) {
                $category = Category::where('slug', $slug)->first();

                if (! $category) {
                    $category = Category::create([
                        'name' => $data['name'],
                        'slug' => $slug,
                        'icon' => 'wrench',
                        'sort_order' => $nextCategoryOrder++,
                        'is_active' => true,
                    ]);
                    $created['categories']++;
                }

                $known = self::existingServiceKeys($category);
                $nextServiceOrder = (int) $category->services()->max('sort_order') + 1;

                foreach ($data['services'] as $key => $service) {
                    if (isset($known[$key])) {
                        continue;
                    }

                    $category->services()->create([
                        'name' => $service['name'],
                        'description' => $service['description'],
                        'keywords' => $service['keywords'],
                        'sort_order' => $nextServiceOrder++,
                        'is_active' => true,
                    ]);
                    $known[$key] = true;
                    $created['services']++;
                }
            }

            return $created;
        });
    }

    /**
     * Planilla de ejemplo para descargar desde el panel.
     */
    public static function templateCsv(): string
    {
        return "\u{FEFF}Categoría;Servicio;Descripción;Palabras clave\n"
            ."Plomería y sanitarios;Cambio de canilla;Cambio de canilla de cocina o baño;canilla grifo pierde gotea\n"
            ."Plomería y sanitarios;Destapación de inodoro;;inodoro tapado\n"
            ."Electricidad;Colocación de ventilador de techo;;ventilador\n";
    }

    /**
     * @param  array<string, array{name: string, services: array<string, array{name: string, description: ?string, keywords: ?string}>}>  $catalog
     * @param  array{description?: mixed, keywords?: mixed}  $extra
     */
    private static function add(array &$catalog, string $category, ?string $service, array $extra = []): void
    {
        $slug = Str::slug($category);

        if ($slug === '') {
            return;
        }

        $catalog[$slug] ??= ['name' => $category, 'services' => []];

        if ($service === null || array_sum(array_map(fn (array $item): int => count($item['services']), $catalog)) >= self::MAX_SERVICES) {
            return;
        }

        $catalog[$slug]['services'][Service::normalize($service)] ??= [
            'name' => $service,
            'description' => self::cleanText($extra['description'] ?? null),
            'keywords' => self::cleanText($extra['keywords'] ?? null),
        ];
    }

    /**
     * @return array<string, true>
     */
    private static function existingServiceKeys(Category $category): array
    {
        return $category->services()->pluck('name')
            ->mapWithKeys(fn (string $name): array => [Service::normalize($name) => true])
            ->all();
    }

    /**
     * @param  array<int, string>  $header
     * @return array{category: int, service: int, description: ?int, keywords: ?int}|null
     */
    private static function detectColumns(array $header): ?array
    {
        $find = function (array $needles) use ($header): ?int {
            foreach ($header as $index => $cell) {
                $cell = Service::normalize($cell);

                foreach ($needles as $needle) {
                    if ($cell !== '' && str_contains($cell, $needle)) {
                        return $index;
                    }
                }
            }

            return null;
        };

        $category = $find(['categor', 'rubro']);
        $service = $find(['servicio', 'trabajo', 'prestacion']);

        if ($category === null || $service === null) {
            return null;
        }

        return ['category' => $category, 'service' => $service, 'description' => $find(['descrip', 'detalle']), 'keywords' => $find(['clave', 'keyword', 'sinonimo'])];
    }

    private static function looksLikeCategory(string $line): bool
    {
        $line = trim($line);
        $letters = preg_replace('/[^\p{L}]/u', '', $line);

        return str_ends_with($line, ':')
            || (bool) preg_match('/^(categor[ií]a|rubro)\b/iu', $line)
            || (mb_strlen($letters) > 3 && $letters === mb_strtoupper($letters));
    }

    /**
     * Quita viñetas, numeración, «Categoría 3:», cantidades entre paréntesis y el «:» final.
     */
    private static function cleanName(?string $value): ?string
    {
        $value = trim((string) $value);
        $value = preg_replace(self::BULLET, '', $value);
        $value = preg_replace('/^(categor[ií]a|rubro)\s*\d*\s*[:.\-–]\s*/iu', '', $value);
        $value = preg_replace('/^\d{1,3}\s*[.)\-–]\s*/u', '', $value);
        $value = preg_replace('/\s*\(\s*\d+[^)]*\)\s*$/u', '', $value);
        $value = trim(preg_replace('/\s+/u', ' ', $value), " \t:;.,");

        if ($value === '') {
            return null;
        }

        // TODO EN MAYÚSCULAS → «Todo en mayúsculas».
        if (mb_strlen($value) > 3 && $value === mb_strtoupper($value)) {
            $value = mb_strtoupper(mb_substr(mb_strtolower($value), 0, 1)).mb_substr(mb_strtolower($value), 1);
        }

        return Str::limit($value, 150, '');
    }

    private static function cleanText(mixed $value): ?string
    {
        $value = trim(preg_replace('/\s+/u', ' ', (string) $value));

        return $value === '' ? null : Str::limit($value, 500, '');
    }

    /**
     * @return array<int, array<int, string>>
     */
    private static function readSpreadsheet(XlsxReader|OdsReader $reader, string $path): array
    {
        $rows = [];

        try {
            $reader->open($path);

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $rows[] = array_map(fn (mixed $cell): string => trim(is_scalar($cell) ? (string) $cell : ''), $row->toArray());
                }

                break; // Solo la primera hoja.
            }
        } catch (Throwable) {
            throw new RuntimeException('No se pudo leer la planilla. Guardala de nuevo como Excel (.xlsx) y volvé a subirla.');
        } finally {
            $reader->close();
        }

        return $rows;
    }

    /**
     * Excel en español guarda CSV con «;» y en Windows-1252: se aceptan ambos.
     *
     * @return array<int, array<int, string>>
     */
    private static function readCsv(string $path): array
    {
        $content = self::toUtf8((string) file_get_contents($path));
        $firstLine = strtok($content, "\n") ?: '';
        $delimiter = collect([';', ',', "\t"])->sortByDesc(fn (string $candidate): int => substr_count($firstLine, $candidate))->first();

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);

        $rows = [];

        while (($row = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
            $rows[] = array_map(fn (?string $cell): string => trim((string) $cell), $row);
        }

        fclose($handle);

        return $rows;
    }

    private static function readPdf(string $path): string
    {
        $result = Process::timeout(30)->run(['pdftotext', '-enc', 'UTF-8', $path, '-']);

        if ($result->failed()) {
            throw new RuntimeException('No se pudo leer el PDF en este servidor. Abrilo, copiá el listado y pegalo en «Pegar el listado».');
        }

        if (trim($result->output()) === '') {
            throw new RuntimeException('El PDF no tiene texto (parece una imagen escaneada). Pasá el listado a Excel o pegalo como texto.');
        }

        return $result->output();
    }

    private static function toUtf8(string $content): string
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

        return mb_check_encoding($content, 'UTF-8') ? $content : mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
    }
}
