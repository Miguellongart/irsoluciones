<?php

namespace Tests\Feature;

use App\Enums\RequestStatus;
use App\Livewire\RequestForm;
use App\Livewire\TrackRequest;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Notifications\NewServiceRequest;
use App\Support\ServiceSelection;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class ServiceRequestFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
        Storage::fake('local');
        Notification::fake();
    }

    private function selectServices(string ...$names): void
    {
        ServiceSelection::set(Service::whereIn('name', $names)->pluck('id')->all());
    }

    private function fillValidForm(): Testable
    {
        return Livewire::test(RequestForm::class)
            ->set('segment', 'hogar')
            ->set('propertyType', 'departamento')
            ->set('locality', 'Caballito, CABA')
            ->set('urgency', 'programable')
            ->set('description', 'Se cayó parte del revoque del baño y hay que reparar la pared.')
            ->set('contactName', 'Ana Pérez')
            ->set('phone', '11 2345-6789')
            ->set('privacy', true);
    }

    public function test_form_validates_required_fields(): void
    {
        $this->selectServices('Albañil general');

        Livewire::test(RequestForm::class)
            ->call('submit')
            ->assertHasErrors(['propertyType', 'locality', 'urgency', 'description', 'contactName', 'phone', 'privacy']);

        $this->assertSame(0, ServiceRequest::count());
    }

    public function test_form_requires_at_least_one_service(): void
    {
        $this->fillValidForm()->call('submit')->assertHasErrors('services');
    }

    public function test_valid_request_is_saved_with_unique_code_photos_and_notifies_admins(): void
    {
        $admin = User::factory()->create();
        $this->selectServices('Albañil general', 'Electricista a domicilio');

        $this->fillValidForm()
            ->set('newPhotos', [UploadedFile::fake()->image('pared.jpg'), UploadedFile::fake()->image('otra.jpg')])
            ->call('removePhoto', 1)
            ->assertCount('photos', 1)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect();

        $request = ServiceRequest::with('services', 'photos')->sole();

        $this->assertMatchesRegularExpression('/^SOL-\d{4}-\d{6}$/', $request->code);
        $this->assertSame(RequestStatus::Nuevo, $request->status);
        $this->assertCount(2, $request->services);
        $this->assertCount(1, $request->photos);
        Storage::disk('local')->assertExists($request->photos->first()->path);
        $this->assertNotNull($request->privacy_accepted_at);
        $this->assertSame([], ServiceSelection::ids());

        Notification::assertSentTo($admin, NewServiceRequest::class);
    }

    public function test_each_request_gets_a_different_code(): void
    {
        $first = ServiceRequest::factory()->create();
        $second = ServiceRequest::factory()->create();

        $this->assertNotSame($first->code, $second->code);
        $this->assertNotSame($first->public_token, $second->public_token);
    }

    public function test_non_image_upload_is_rejected(): void
    {
        $this->selectServices('Albañil general');

        Livewire::test(RequestForm::class)
            ->set('newPhotos', [UploadedFile::fake()->create('virus.pdf', 100, 'application/pdf')])
            ->assertHasErrors('newPhotos.*');
    }

    public function test_risk_warning_is_shown_for_electrical_services(): void
    {
        $this->selectServices('Electricista a domicilio');

        Livewire::test(RequestForm::class)->assertSee('cortá la luz desde el tablero');
    }

    public function test_order_status_page_hides_private_data(): void
    {
        $request = ServiceRequest::factory()->create([
            'phone' => '1155556666',
            'email' => 'cliente@example.com',
            'address' => 'Av. Siempreviva 742',
        ]);

        $this->get(route('orders.show', $request->public_token))
            ->assertOk()
            ->assertSee($request->code)
            ->assertDontSee('1155556666')
            ->assertDontSee('cliente@example.com')
            ->assertDontSee('Av. Siempreviva 742');
    }

    public function test_tracking_requires_matching_phone(): void
    {
        $request = ServiceRequest::factory()->create(['phone' => '11 5555-6666']);

        Livewire::test(TrackRequest::class)
            ->set('code', $request->code)
            ->set('phone', '11 0000-0000')
            ->call('find')
            ->assertHasErrors('code');

        Livewire::test(TrackRequest::class)
            ->set('code', strtolower($request->code))
            ->set('phone', '+54 9 11 5555-6666')
            ->call('find')
            ->assertRedirect(route('orders.show', $request->public_token));
    }

    public function test_status_change_records_timestamps(): void
    {
        $request = ServiceRequest::factory()->create();

        $request->update(['status' => RequestStatus::Cerrado]);

        $this->assertNotNull($request->fresh()->closed_at);
    }
}
