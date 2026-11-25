<?php

namespace App\Console\Commands;

use App\Enums\EventType;
use App\Enums\PropertyType;
use App\Enums\RequestStatus;
use App\Enums\Segment;
use App\Enums\TimeSlot;
use App\Enums\Urgency;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Client;
use App\Models\Provider;
use App\Models\RequestEvent;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

/**
 * Datos de PRUEBA para conocer el panel. Nunca usar en producción:
 * todo queda marcado con origen «prueba» y se borra con --clean.
 */
class DemoData extends Command
{
    protected $signature = 'irs:demo {--clean : Borra todos los datos de prueba} {--count=18 : Cantidad de solicitudes}';

    protected $description = 'Crea (o borra) solicitudes y prestadores de PRUEBA para probar el panel';

    private const SOURCE = 'prueba';

    private const PROVIDER_TAG = '[PRUEBA]';

    /**
     * Usuarios de prueba para probar cada rol del panel (solo en desarrollo).
     */
    private const USER_DOMAIN = '@prueba.test';

    private const USER_PASSWORD = 'prueba-irs-2026';

    public function handle(): int
    {
        if (app()->environment('production')) {
            $this->error('Los datos de prueba no se pueden usar en producción.');

            return self::FAILURE;
        }

        $this->clean();

        if ($this->option('clean')) {
            $this->info('Datos de prueba eliminados.');

            return self::SUCCESS;
        }

        if (Service::doesntExist()) {
            $this->error('Primero cargá el catálogo: php artisan db:seed --class=CatalogSeeder');

            return self::FAILURE;
        }

        DB::transaction(function (): void {
            $providers = $this->createProviders();
            $count = max(1, (int) $this->option('count'));

            for ($i = 0; $i < $count; $i++) {
                $this->createRequest($i, $providers);
            }

            $this->createUsers($providers);
        });

        $this->info("Listo: {$this->option('count')} solicitudes y 4 prestadores de PRUEBA.");
        $this->table(['Rol', 'Correo', 'Contraseña'], collect(['operador', 'tecnico', 'cliente'])
            ->map(fn (string $alias): array => [ucfirst($alias), $alias.self::USER_DOMAIN, self::USER_PASSWORD])
            ->all());
        $this->line('Para borrarlos: php artisan irs:demo --clean');

        return self::SUCCESS;
    }

    private function clean(): void
    {
        ServiceRequest::withTrashed()->where('source', self::SOURCE)->get()->each(function (ServiceRequest $request): void {
            Storage::disk('local')->deleteDirectory('request-photos/'.$request->id);
            $request->forceDelete();
        });

        Provider::withTrashed()->where('name', 'like', self::PROVIDER_TAG.'%')->forceDelete();

        User::where('email', 'like', '%'.self::USER_DOMAIN)->delete();

        Client::whereDoesntHave('serviceRequests', fn ($query) => $query->withTrashed())->delete();
    }

    /**
     * Un usuario por rol: el técnico queda vinculado al prestador con más trabajos
     * y el cliente al cliente con más pedidos.
     *
     * @param  array<int, Provider>  $providers
     */
    private function createUsers(array $providers): void
    {
        if (Role::where('name', UserRole::Tecnico->value)->doesntExist()) {
            $this->call('db:seed', ['--class' => RolesSeeder::class, '--no-interaction' => true]);
        }

        $busiestProvider = collect($providers)->sortByDesc(fn (Provider $provider): int => $provider->serviceRequests()->count())->first();
        $recurringClient = Client::withCount('serviceRequests')->orderByDesc('service_requests_count')->first();

        $users = [
            ['operador', 'Operador de prueba', UserRole::Operador, []],
            ['tecnico', 'Técnico de prueba', UserRole::Tecnico, ['provider_id' => $busiestProvider?->id]],
            ['cliente', 'Cliente de prueba', UserRole::Cliente, ['client_id' => $recurringClient?->id]],
        ];

        foreach ($users as [$alias, $name, $role, $link]) {
            User::create([
                'name' => $name,
                'email' => $alias.self::USER_DOMAIN,
                'password' => self::USER_PASSWORD,
                ...$link,
            ])->assignRole($role->value);
        }
    }

    /**
     * @return array<int, Provider>
     */
    private function createProviders(): array
    {
        $data = [
            ['Prestador Albañilería', ['albanileria-y-construccion', 'pintura-y-terminaciones'], 'CABA, Zona Sur', 8],
            ['Prestador Electricidad', ['electricidad', 'seguridad-tecnologia-y-domotica'], 'CABA, Zona Norte', 6],
            ['Prestador Plomería y Gas', ['plomeria-y-sanitarios', 'gas-y-artefactos-a-gas', 'destapaciones-y-desagues'], 'CABA, Zona Oeste', 8],
            ['Prestador Techos', ['techos-zingueria-e-impermeabilizacion', 'humedad-y-aislaciones'], 'Zona Sur', 3],
        ];

        $checks = ['identidad', 'experiencia', 'referencias', 'matriculas', 'seguros', 'presupuestos', 'cobertura', 'reclamos'];

        return collect($data)->map(function (array $row, int $index) use ($checks): Provider {
            [$name, $slugs, $zones, $verified] = $row;

            $provider = Provider::create([
                'name' => self::PROVIDER_TAG.' '.$name,
                'phone' => '11000000'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                'email' => 'prestador'.($index + 1).'@example.com',
                'coverage_zones' => $zones,
                'verification_checks' => array_slice($checks, 0, $verified),
                'notes' => 'Prestador de PRUEBA. Borrar con php artisan irs:demo --clean',
            ]);

            $provider->categories()->sync(Category::whereIn('slug', $slugs)->pluck('id'));

            return $provider;
        })->all();
    }

    /**
     * @param  array<int, Provider>  $providers
     */
    private function createRequest(int $index, array $providers): void
    {
        $localities = ['Caballito, CABA', 'Palermo, CABA', 'Quilmes', 'Lanús', 'San Isidro', 'Morón', 'Flores, CABA', 'Avellaneda', 'Vicente López', 'Ramos Mejía'];
        $descriptions = [
            'Se cayó parte del revoque del baño y hay que reparar la pared antes de pintar.',
            'Salta la térmica cuando enciendo el horno eléctrico y el aire al mismo tiempo.',
            'Entra agua por el techo de chapa del quincho cuando llueve fuerte.',
            'Necesito un presupuesto para levantar una pared de ladrillo en el patio.',
            'Hay una grieta grande en la pared del living que viene creciendo.',
            'Queremos hacer el contrapiso de una habitación nueva de 12 m².',
            'Pierde agua debajo de la bacha de la cocina, gotea todo el tiempo.',
            'Oficina de 80 m²: necesitamos revisar toda la instalación eléctrica.',
            'Departamento a estrenar alquiler: arreglos varios antes de entregarlo.',
        ];

        // Distribución realista del embudo: muchos nuevos, menos cerrados.
        $statuses = [RequestStatus::Nuevo, RequestStatus::Nuevo, RequestStatus::Nuevo, RequestStatus::Cotizado, RequestStatus::Cotizado, RequestStatus::Confirmado, RequestStatus::Cerrado, RequestStatus::Cerrado, RequestStatus::Cancelado];
        $status = $statuses[$index % count($statuses)];
        $segment = [Segment::Hogar, Segment::Hogar, Segment::Hogar, Segment::Empresa, Segment::Inmobiliaria][$index % 5];
        $createdAt = Carbon::now()->subDays($status === RequestStatus::Nuevo ? random_int(0, 3) : random_int(4, 55))->setTime(random_int(8, 21), random_int(0, 59));

        $services = Service::inRandomOrder()->limit(random_int(1, 2))->get();

        $request = ServiceRequest::create([
            'segment' => $segment,
            'property_type' => $segment === Segment::Empresa ? PropertyType::Local : collect([PropertyType::Casa, PropertyType::Departamento])->random(),
            'locality' => $localities[$index % count($localities)],
            'address' => 'Calle de prueba '.random_int(100, 4999),
            'urgency' => $index % 4 === 0 ? Urgency::Urgente : Urgency::Programable,
            'preferred_date' => $index % 4 === 0 ? null : $createdAt->copy()->addDays(random_int(2, 10)),
            'time_slot' => collect(TimeSlot::cases())->random(),
            'description' => $descriptions[$index % count($descriptions)],
            'contact_name' => 'Cliente Prueba '.(($index % 14) + 1),
            'phone' => '1199'.str_pad((string) (($index % 14) + 1), 6, '0', STR_PAD_LEFT),
            'company_name' => $segment === Segment::Hogar ? null : ($segment === Segment::Empresa ? 'Empresa Prueba' : 'Inmobiliaria Prueba').' '.(($index % 14) + 1),
            'email' => 'cliente'.($index + 1).'@example.com',
            'privacy_accepted_at' => $createdAt,
            'source' => self::SOURCE,
        ]);

        $request->services()->sync($services->pluck('id'));

        if ($index % 6 === 5) {
            $request->categories()->sync(Category::whereDoesntHave('services')->inRandomOrder()->limit(1)->pluck('id'));
        }

        if ($index % 5 === 0) {
            $this->attachDemoPhoto($request);
        }

        $this->advance($request, $status, $createdAt, $providers);

        $request->forceFill(['created_at' => $createdAt])->saveQuietly();
        $request->update(['admin_notes' => 'DATOS DE PRUEBA']);
        RequestEvent::where('service_request_id', $request->id)->where('type', EventType::Creada)->update(['created_at' => $createdAt]);
    }

    /**
     * Hace avanzar la solicitud por el embudo para que el historial y los indicadores tengan datos.
     *
     * @param  array<int, Provider>  $providers
     */
    private function advance(ServiceRequest $request, RequestStatus $target, Carbon $createdAt, array $providers): void
    {
        $moment = $createdAt->copy();
        $order = [RequestStatus::Cotizado, RequestStatus::Confirmado, RequestStatus::Cerrado];

        if ($target === RequestStatus::Nuevo) {
            return;
        }

        if ($target === RequestStatus::Cancelado) {
            $this->travel($moment->addDay(), fn () => $request->update(['status' => RequestStatus::Cotizado, 'quoted_amount' => 60000]));
            $this->travel($moment->addDays(2), fn () => $request->update(['status' => RequestStatus::Cancelado, 'cancel_reason' => 'El cliente consiguió otro presupuesto (prueba)']));

            return;
        }

        $quoted = random_int(25, 300) * 1000;

        foreach ($order as $step) {
            $moment->addDays(random_int(1, 3));

            $changes = ['status' => $step];

            if ($step === RequestStatus::Cotizado) {
                $labor = (int) round($quoted * 0.7 / 1000) * 1000;
                $changes['quote_items'] = [
                    ['concept' => 'Mano de obra (prueba)', 'amount' => $labor],
                    ['concept' => 'Materiales (prueba)', 'amount' => $quoted - $labor],
                ];
                $changes['quote_notes'] = 'Presupuesto de prueba generado automáticamente.';
            }

            if ($step === RequestStatus::Confirmado) {
                $changes['provider_id'] = $providers[array_rand($providers)]->id;
            }

            if ($step === RequestStatus::Cerrado) {
                $changes['final_amount'] = $quoted;
                $changes['provider_cost'] = (int) round($quoted * random_int(60, 75) / 100);
            }

            $this->travel($moment, fn () => $request->update($changes));

            if ($step === RequestStatus::Confirmado && random_int(0, 2) === 0) {
                $this->travel($moment->copy()->addHours(5), fn () => $request->events()->create([
                    'type' => EventType::Incidencia,
                    'body' => 'El prestador llegó una hora tarde (prueba).',
                ]));
            }

            if ($step === $target) {
                return;
            }
        }
    }

    private function travel(Carbon $moment, callable $callback): void
    {
        Carbon::setTestNow($moment);
        $callback();
        Carbon::setTestNow();
    }

    private function attachDemoPhoto(ServiceRequest $request): void
    {
        $image = imagecreatetruecolor(800, 600);
        imagefill($image, 0, 0, imagecolorallocate($image, 13, 110, 253));
        imagestring($image, 5, 320, 290, 'FOTO DE PRUEBA', imagecolorallocate($image, 255, 255, 255));
        ob_start();
        imagejpeg($image, null, 80);
        $jpeg = ob_get_clean();
        imagedestroy($image);

        $path = 'request-photos/'.$request->id.'/prueba.jpg';
        Storage::disk('local')->put($path, $jpeg);

        $request->photos()->create(['path' => $path, 'original_name' => 'prueba.jpg', 'size' => strlen($jpeg)]);
    }
}
