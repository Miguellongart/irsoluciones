<?php

namespace Tests\Feature;

use App\Enums\EventType;
use App\Enums\RequestStatus;
use App\Livewire\Catalog;
use App\Livewire\RequestForm;
use App\Models\Category;
use App\Models\Provider;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\ServiceSelection;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class ImprovementsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
        Storage::fake('local');
        Notification::fake();
    }

    private function validForm(): Testable
    {
        return Livewire::test(RequestForm::class)
            ->set('propertyType', 'casa')
            ->set('locality', 'Quilmes')
            ->set('urgency', 'urgente')
            ->set('description', 'Pierde agua la canilla de la cocina aunque esté cerrada.')
            ->set('contactName', 'Juan Gómez')
            ->set('phone', '11 4444-5555')
            ->set('privacy', true);
    }

    public function test_client_can_request_a_general_consultation_for_an_empty_category(): void
    {
        $plumbing = Category::where('slug', 'plomeria-y-sanitarios')->firstOrFail();

        Livewire::test(Catalog::class)
            ->call('toggleCategory', $plumbing->id)
            ->assertSee('1 elegido');

        $this->validForm()->call('submit')->assertHasNoErrors();

        $request = ServiceRequest::with('categories')->sole();
        $this->assertTrue($request->categories->contains($plumbing));
        $this->assertStringContainsString('Consulta: Plomería y sanitarios', $request->summary());
    }

    public function test_category_page_is_indexable_and_lists_its_services(): void
    {
        $this->get('/servicios/albanileria-y-construccion')
            ->assertOk()
            ->assertSee('<title>Albañilería y construcción · IR Soluciones</title>', false)
            ->assertSee('rel="canonical"', false)
            ->assertSee('BreadcrumbList')
            ->assertSee('Albañil general')
            ->assertDontSee('Electricista a domicilio');
    }

    public function test_inactive_category_page_returns_404(): void
    {
        Category::where('slug', 'electricidad')->update(['is_active' => false]);

        $this->get('/servicios/electricidad')->assertNotFound();
    }

    public function test_service_page_lets_the_client_select_it(): void
    {
        $service = Service::where('name', 'Revoque fino')->firstOrFail();

        $this->get(route('services.show', [$service->category, $service]))
            ->assertOk()
            ->assertSee('"@type":"Service"', false);

        $this->post(route('services.select', $service), ['then' => 'request'])
            ->assertRedirect(route('request.create'));

        $this->assertSame([$service->id], ServiceSelection::ids());
    }

    public function test_service_from_another_category_returns_404(): void
    {
        $this->get('/servicios/electricidad/albanil-general')->assertNotFound();
    }

    public function test_sitemap_lists_categories_and_services(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('services.category', 'plomeria-y-sanitarios'))
            ->assertSee(route('services.show', ['albanileria-y-construccion', 'albanil-general']));
    }

    public function test_private_pages_are_not_indexed(): void
    {
        $request = ServiceRequest::factory()->create();

        $this->get(route('orders.show', $request->public_token))->assertSee('noindex', false);
        $this->get(route('orders'))->assertSee('noindex', false);
    }

    public function test_honeypot_silently_discards_bots(): void
    {
        ServiceSelection::add(Service::firstOrFail()->id);

        $this->validForm()->set('website', 'http://spam.example')->call('submit')->assertRedirect(route('home'));

        $this->assertSame(0, ServiceRequest::count());
    }

    public function test_same_phone_is_limited_to_five_requests_per_hour(): void
    {
        $serviceId = Service::firstOrFail()->id;

        foreach (range(1, 5) as $attempt) {
            ServiceSelection::add($serviceId);
            $this->validForm()->call('submit')->assertHasNoErrors();
        }

        ServiceSelection::add($serviceId);
        $this->validForm()->call('submit')->assertHasErrors('form');

        $this->assertSame(5, ServiceRequest::count());
    }

    public function test_heic_photos_are_accepted(): void
    {
        ServiceSelection::add(Service::firstOrFail()->id);

        Livewire::test(RequestForm::class)
            ->set('newPhotos', [UploadedFile::fake()->create('IMG_0001.heic', 900, 'image/heic')])
            ->assertHasNoErrors()
            ->assertCount('photos', 1);
    }

    public function test_history_records_creation_status_and_assignment(): void
    {
        $this->actingAs($admin = User::factory()->create());
        $request = ServiceRequest::factory()->create();
        $provider = Provider::factory()->create();

        $request->update(['status' => RequestStatus::Cotizado, 'provider_id' => $provider->id]);

        $types = $request->events()->pluck('type')->all();
        $this->assertContains(EventType::Creada, $types);
        $this->assertContains(EventType::Estado, $types);
        $this->assertContains(EventType::Asignacion, $types);

        $statusEvent = $request->events()->where('type', EventType::Estado)->sole();
        $this->assertSame(RequestStatus::Nuevo, $statusEvent->from_status);
        $this->assertSame(RequestStatus::Cotizado, $statusEvent->to_status);
        $this->assertSame($admin->id, $statusEvent->user_id);
    }

    public function test_whatsapp_template_redirects_and_is_logged(): void
    {
        $this->actingAs(User::factory()->create());
        $request = ServiceRequest::factory()->create(['phone' => '11 2345-6789', 'quoted_amount' => 45000]);

        $response = $this->get(route('admin.whatsapp', [$request, 'presupuesto']));

        $response->assertRedirect();
        $this->assertStringStartsWith('https://wa.me/5491123456789?text=', $response->headers->get('Location'));
        $this->assertStringContainsString(rawurlencode(route('orders.show', $request->public_token)), $response->headers->get('Location'));
        $this->assertTrue($request->events()->where('type', EventType::WhatsApp)->exists());
    }

    public function test_provider_message_does_not_include_client_contact(): void
    {
        $this->actingAs(User::factory()->create());
        $provider = Provider::factory()->create(['phone' => '1166667777']);
        $request = ServiceRequest::factory()->create(['phone' => '1123456789', 'provider_id' => $provider->id]);

        $location = $this->get(route('admin.whatsapp', [$request, 'prestador']))->headers->get('Location');

        $this->assertStringStartsWith('https://wa.me/5491166667777', $location);
        $this->assertStringNotContainsString('1123456789', urldecode($location));
    }

    public function test_unknown_template_or_guest_cannot_use_whatsapp_route(): void
    {
        $request = ServiceRequest::factory()->create();

        $this->get(route('admin.whatsapp', [$request, 'contacto']))->assertRedirect('/admin/login');

        $this->actingAs(User::factory()->create());
        $this->get(route('admin.whatsapp', [$request, 'presupuesto']))->assertNotFound();
    }
}
