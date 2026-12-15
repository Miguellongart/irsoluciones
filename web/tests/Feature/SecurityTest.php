<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Pages\Auth\Login;
use App\Filament\Resources\LoginAttempts\LoginAttemptResource;
use App\Models\Provider;
use App\Models\RequestPhoto;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\LoginProtection;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CatalogSeeder::class, RolesSeeder::class]);
        Storage::fake('local');
    }

    private function photoFor(ServiceRequest $serviceRequest): RequestPhoto
    {
        $path = UploadedFile::fake()->image('foto.jpg')->store('request-photos/'.$serviceRequest->id, 'local');

        return RequestPhoto::create(['service_request_id' => $serviceRequest->id, 'path' => $path]);
    }

    public function test_technician_only_sees_photos_of_assigned_jobs(): void
    {
        $provider = Provider::factory()->create();
        $technician = User::factory()->withRole(UserRole::Tecnico)->create(['provider_id' => $provider->id]);
        $assigned = ServiceRequest::factory()->create(['provider_id' => $provider->id]);
        $other = ServiceRequest::factory()->create();

        $this->actingAs($technician);

        $this->get(route('admin.photos.show', $this->photoFor($assigned)))->assertOk();
        $this->get(route('admin.photos.show', $this->photoFor($other)))->assertForbidden();
    }

    public function test_client_only_sees_photos_of_own_requests(): void
    {
        $own = ServiceRequest::factory()->create(['phone' => '11 2345-6789']);
        $other = ServiceRequest::factory()->create(['phone' => '11 9999-8888']);
        $client = User::factory()->withRole(UserRole::Cliente)->create(['client_id' => $own->client_id]);

        $this->actingAs($client);

        $this->get(route('admin.photos.show', $this->photoFor($own)))->assertOk();
        $this->get(route('admin.photos.show', $this->photoFor($other)))->assertForbidden();
    }

    public function test_user_without_role_cannot_see_photos(): void
    {
        $user = User::factory()->create();
        $user->syncRoles([]);

        $this->actingAs($user->fresh())
            ->get(route('admin.photos.show', $this->photoFor(ServiceRequest::factory()->create())))
            ->assertForbidden();
    }

    public function test_only_staff_can_open_whatsapp_links_with_client_data(): void
    {
        $provider = Provider::factory()->create();
        $serviceRequest = ServiceRequest::factory()->create(['provider_id' => $provider->id]);
        $url = route('admin.whatsapp', [$serviceRequest, 'contacto']);

        $technician = User::factory()->withRole(UserRole::Tecnico)->create(['provider_id' => $provider->id]);
        $this->actingAs($technician)->get($url)->assertForbidden();

        $client = User::factory()->withRole(UserRole::Cliente)->create(['client_id' => $serviceRequest->client_id]);
        $this->actingAs($client)->get($url)->assertForbidden();

        $this->assertSame(0, $serviceRequest->events()->where('type', 'whatsapp')->count());

        $this->actingAs(User::factory()->operator()->create())->get($url)->assertRedirect();
    }

    public function test_failed_and_successful_logins_are_recorded(): void
    {
        $user = User::factory()->operator()->create(['email' => 'operador@example.com', 'password' => 'clave-correcta']);

        Livewire::test(Login::class)
            ->fillForm(['email' => 'operador@example.com', 'password' => 'otra-clave'])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);

        Livewire::test(Login::class)
            ->fillForm(['email' => 'operador@example.com', 'password' => 'clave-correcta'])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('login_attempts', ['email' => 'operador@example.com', 'successful' => false, 'user_id' => $user->id]);
        $this->assertDatabaseHas('login_attempts', ['email' => 'operador@example.com', 'successful' => true]);
        $this->assertSame(0, RateLimiter::attempts(LoginProtection::accountKey('operador@example.com')));
    }

    public function test_account_is_locked_after_repeated_failures_from_any_ip_and_admins_are_notified(): void
    {
        $admin = User::factory()->create();
        User::factory()->operator()->create(['email' => 'operador@example.com', 'password' => 'clave-correcta']);

        // Los fallos previos pueden venir de IPs distintas: el contador es por cuenta.
        for ($i = 1; $i < LoginProtection::MAX_FAILED_ATTEMPTS; $i++) {
            RateLimiter::hit(LoginProtection::accountKey('operador@example.com'), LoginProtection::LOCK_SECONDS);
        }

        Livewire::test(Login::class)
            ->fillForm(['email' => 'Operador@Example.com', 'password' => 'otra-clave'])
            ->call('authenticate');

        $this->assertDatabaseHas('login_attempts', ['email' => 'operador@example.com', 'locked' => true]);
        $this->assertSame(1, $admin->notifications()->count());

        Livewire::test(Login::class)
            ->fillForm(['email' => 'operador@example.com', 'password' => 'clave-correcta'])
            ->call('authenticate')
            ->assertNotified('Acceso bloqueado temporalmente');

        $this->assertGuest();
    }

    public function test_only_admins_see_the_access_log(): void
    {
        $this->actingAs(User::factory()->create())->get(LoginAttemptResource::getUrl())->assertOk();
        $this->actingAs(User::factory()->operator()->create())->get(LoginAttemptResource::getUrl())->assertForbidden();
    }

    public function test_admins_must_set_up_two_factor_authentication(): void
    {
        config(['irsoluciones.require_admin_mfa' => true]);

        $admin = User::factory()->create();

        $this->actingAs($admin)->get('/admin')->assertRedirect('/admin/profile');
        $this->actingAs($admin)->get('/admin/profile')->assertOk();

        $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $this->actingAs($admin->fresh())->get('/admin')->assertOk();

        $this->actingAs(User::factory()->operator()->create())->get('/admin')->assertOk();
    }

    public function test_responses_send_security_headers_and_hide_php_version(): void
    {
        $response = $this->get('/');

        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('X-Powered-By');

        $this->assertStringContainsString("frame-ancestors 'self'", $response->headers->get('Content-Security-Policy'));
    }

    public function test_mass_requests_from_one_ip_are_throttled(): void
    {
        for ($i = 0; $i < 300; $i++) {
            RateLimiter::hit(md5('web'.'ip:127.0.0.1'));
        }

        $this->get('/ayuda')->assertStatus(429);
    }

    public function test_admin_panel_pages_are_throttled_too(): void
    {
        for ($i = 0; $i < 300; $i++) {
            RateLimiter::hit(md5('web'.'ip:127.0.0.1'));
        }

        $this->get('/admin/login')->assertStatus(429);
    }

    public function test_rate_limits_do_not_use_the_database_cache(): void
    {
        config(['cache.default' => 'database']);
        $this->app->forgetInstance(\Illuminate\Cache\RateLimiter::class);
        $this->app->forgetInstance('cache');
        $this->app->forgetInstance('cache.store');
        RateLimiter::clearResolvedInstances();

        RateLimiter::hit('prueba-flood');

        $this->assertSame(1, RateLimiter::attempts('prueba-flood'));
        $this->assertDatabaseCount('cache', 0);
    }
}
