<?php

namespace Tests\Feature;

use App\Enums\EventType;
use App\Enums\RequestStatus;
use App\Livewire\RequestForm;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Notifications\ClientRequestReceived;
use App\Notifications\ClientStatusChanged;
use App\Support\ServiceSelection;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class ClientCommunicationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
        Notification::fake();
    }

    private function submit(string $email): void
    {
        ServiceSelection::add(Service::firstOrFail()->id);

        Livewire::test(RequestForm::class)
            ->set('propertyType', 'casa')
            ->set('locality', 'Lanús')
            ->set('urgency', 'programable')
            ->set('description', 'Necesito revocar una pared del patio que se está descascarando.')
            ->set('contactName', 'María López')
            ->set('phone', '011 15 2345-6789')
            ->set('email', $email)
            ->set('privacy', true)
            ->call('submit')
            ->assertHasNoErrors();
    }

    public function test_phone_is_stored_in_international_format(): void
    {
        $this->submit('');

        $this->assertSame('+5491123456789', ServiceRequest::sole()->phone);
    }

    public function test_phone_without_area_code_is_rejected(): void
    {
        ServiceSelection::add(Service::firstOrFail()->id);

        Livewire::test(RequestForm::class)
            ->set('phone', '4567-8901')
            ->call('submit')
            ->assertHasErrors('phone');
    }

    public function test_client_gets_confirmation_email_and_it_is_logged(): void
    {
        $this->submit('maria@example.com');

        Notification::assertSentOnDemand(ClientRequestReceived::class, fn ($notification, $channels, AnonymousNotifiable $notifiable) => $notifiable->routes['mail'] === 'maria@example.com');
        $this->assertTrue(ServiceRequest::sole()->events()->where('type', EventType::Correo)->exists());
    }

    public function test_no_email_is_sent_when_client_left_none(): void
    {
        $this->submit('');

        Notification::assertNotSentTo(new AnonymousNotifiable, ClientRequestReceived::class);
        Notification::assertSentOnDemandTimes(ClientRequestReceived::class, 0);
    }

    public function test_status_change_notifies_the_client(): void
    {
        $request = ServiceRequest::factory()->create(['email' => 'cliente@example.com', 'quoted_amount' => 50000]);

        $request->update(['status' => RequestStatus::Cotizado]);

        Notification::assertSentOnDemand(ClientStatusChanged::class);
        $this->assertTrue($request->events()->where('type', EventType::Correo)->exists());
    }

    public function test_test_data_never_emails_anyone(): void
    {
        $request = ServiceRequest::factory()->create(['email' => 'cliente@example.com', 'source' => 'prueba']);

        $request->update(['status' => RequestStatus::Cerrado]);

        Notification::assertSentOnDemandTimes(ClientStatusChanged::class, 0);
    }
}
