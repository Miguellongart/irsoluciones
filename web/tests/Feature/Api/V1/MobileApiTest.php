<?php

namespace Tests\Feature\Api\V1;

use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Provider;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Notifications\NewServiceRequest;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MobileApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CatalogSeeder::class, RolesSeeder::class]);
        Storage::fake('local');
        Notification::fake();
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return [
            'services' => [Service::firstOrFail()->id],
            'segment' => 'hogar',
            'property_type' => 'departamento',
            'locality' => 'Palermo, CABA',
            'urgency' => 'programable',
            'time_slot' => 'manana',
            'description' => 'Pierde agua la canilla de la cocina desde ayer.',
            'contact_name' => 'Laura Gómez',
            'phone' => '11 2345-6789',
            'privacy' => true,
            ...$overrides,
        ];
    }

    public function test_bootstrap_returns_form_options_and_hides_empty_contact_data(): void
    {
        config(['irsoluciones.whatsapp' => '']);

        $this->getJson('/api/v1/bootstrap')
            ->assertOk()
            ->assertJsonPath('data.business.whatsapp', null)
            ->assertJsonPath('data.limits.max_photos', 5)
            ->assertJsonCount(3, 'data.options.segments')
            ->assertJsonStructure(['data' => ['faqs' => [['question', 'answer']]]]);
    }

    public function test_catalog_lists_active_categories_with_their_services(): void
    {
        Category::firstOrFail()->update(['is_active' => false]);

        $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonCount(Category::active()->count(), 'data')
            ->assertJsonPath('meta.total_services', Service::whereHas('category', fn ($query) => $query->active())->count())
            ->assertJsonStructure(['data' => [['id', 'name', 'icon', 'url', 'services']]]);
    }

    public function test_search_ignores_accents_like_the_web(): void
    {
        $withAccent = $this->getJson('/api/v1/search?q=plomería')->assertOk()->json('data');
        $withoutAccent = $this->getJson('/api/v1/search?q=plomeria')->json('data');

        $this->assertNotEmpty($withAccent['categories']);
        $this->assertSame($withAccent, $withoutAccent);
    }

    public function test_app_request_is_created_with_photos_and_notifies_only_the_team(): void
    {
        $admin = User::factory()->create();
        $technician = User::factory()->withRole(UserRole::Tecnico)->create(['provider_id' => Provider::factory()->create()->id]);

        $response = $this->post('/api/v1/requests', $this->validPayload([
            'photos' => [UploadedFile::fake()->image('canilla.jpg')],
        ]), ['Accept' => 'application/json'])->assertCreated();

        $request = ServiceRequest::firstOrFail();

        $response->assertJsonPath('data.code', $request->code)
            ->assertJsonPath('data.token', $request->public_token)
            ->assertJsonMissingPath('data.phone');
        $this->assertSame('app', $request->source);
        $this->assertCount(1, $request->photos);
        Storage::disk('local')->assertExists($request->photos->first()->path);
        Notification::assertSentTo($admin, NewServiceRequest::class);
        Notification::assertNotSentTo($technician, NewServiceRequest::class);
    }

    public function test_request_needs_a_service_and_valid_data(): void
    {
        $this->postJson('/api/v1/requests', $this->validPayload(['services' => [], 'phone' => '123', 'privacy' => false]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['services', 'phone', 'privacy']);
    }

    public function test_honeypot_blocks_bots(): void
    {
        $this->postJson('/api/v1/requests', $this->validPayload(['website' => 'http://spam.test']))->assertUnprocessable();

        $this->assertDatabaseCount('service_requests', 0);
    }

    public function test_order_status_hides_private_data(): void
    {
        $request = ServiceRequest::factory()->create(['email' => 'cliente@example.com', 'address' => 'Av. Siempre Viva 742']);

        $response = $this->getJson('/api/v1/requests/'.$request->public_token)->assertOk()
            ->assertJsonPath('data.status.value', RequestStatus::Nuevo->value);

        $this->assertStringNotContainsString('cliente@example.com', $response->getContent());
        $this->assertStringNotContainsString('Siempre Viva', $response->getContent());
    }

    public function test_lookup_requires_the_matching_phone(): void
    {
        $request = ServiceRequest::factory()->create(['phone' => '11 2345-6789']);

        $this->postJson('/api/v1/requests/lookup', ['code' => $request->code, 'phone' => '11 9999-0000'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');

        $this->postJson('/api/v1/requests/lookup', ['code' => $request->code, 'phone' => '+54 9 11 2345-6789'])
            ->assertOk()
            ->assertJsonPath('data.token', $request->public_token);
    }
}
