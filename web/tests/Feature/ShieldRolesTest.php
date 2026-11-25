<?php

namespace Tests\Feature;

use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Filament\Pages\Board;
use App\Filament\Resources\Clients\Pages\ListClients;
use App\Filament\Resources\ServiceRequests\Pages\EditServiceRequest;
use App\Filament\Resources\ServiceRequests\Pages\ListServiceRequests;
use App\Filament\Resources\ServiceRequests\Pages\ViewServiceRequest;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Models\Provider;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ShieldRolesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CatalogSeeder::class, RolesSeeder::class]);
    }

    public function test_user_without_role_cannot_enter_the_panel(): void
    {
        $user = User::factory()->create();
        $user->syncRoles([]);

        $this->actingAs($user->fresh())->get('/admin')->assertForbidden();
    }

    public function test_technician_only_sees_and_updates_assigned_jobs(): void
    {
        $provider = Provider::factory()->create();
        $technician = User::factory()->withRole(UserRole::Tecnico)->create(['provider_id' => $provider->id]);

        $service = Service::first();
        $assigned = ServiceRequest::factory()->create(['provider_id' => $provider->id, 'status' => RequestStatus::Confirmado]);
        $assigned->services()->attach($service);
        $other = ServiceRequest::factory()->create();

        $this->actingAs($technician);

        Livewire::test(ListServiceRequests::class)
            ->assertCanSeeTableRecords([$assigned])
            ->assertCanNotSeeTableRecords([$other]);

        $this->get(EditServiceRequest::getUrl(['record' => $other]))->assertNotFound();
        $this->get(ListClients::getUrl())->assertForbidden();
        $this->get(Board::getUrl())->assertForbidden();

        Livewire::test(EditServiceRequest::class, ['record' => $assigned->getRouteKey()])
            ->assertFormFieldHidden('quoted_amount')
            ->assertFormFieldHidden('admin_notes')
            ->assertFormFieldDisabled('description')
            ->fillForm(['status' => RequestStatus::Cerrado])
            ->call('save')
            ->assertHasNoFormErrors();

        $assigned->refresh();
        $this->assertSame(RequestStatus::Cerrado, $assigned->status);
        $this->assertTrue($assigned->services->contains($service));
        $this->assertSame($provider->id, $assigned->provider_id);
    }

    public function test_client_only_sees_own_requests_read_only(): void
    {
        $own = ServiceRequest::factory()->create(['phone' => '11 2345-6789']);
        $other = ServiceRequest::factory()->create(['phone' => '11 9999-8888']);
        $client = User::factory()->withRole(UserRole::Cliente)->create(['client_id' => $own->client_id]);

        $this->actingAs($client);

        Livewire::test(ListServiceRequests::class)
            ->assertCanSeeTableRecords([$own])
            ->assertCanNotSeeTableRecords([$other]);

        $this->get(ViewServiceRequest::getUrl(['record' => $own]))->assertOk()->assertDontSee('Notas internas');
        $this->get(EditServiceRequest::getUrl(['record' => $own]))->assertForbidden();
        $this->get(ViewServiceRequest::getUrl(['record' => $other]))->assertNotFound();
    }

    public function test_operator_sees_everything_operational_but_not_finances(): void
    {
        $operator = User::factory()->operator()->create();
        $requests = ServiceRequest::factory()->count(2)->create();

        $this->actingAs($operator);

        Livewire::test(ListServiceRequests::class)->assertCanSeeTableRecords($requests);
        $this->assertTrue($operator->can('View:Board'));
        $this->assertFalse($operator->canSeeFinancials());
        $this->assertFalse($operator->can('delete', $requests->first()));
    }

    public function test_admin_creates_a_technician_linked_to_a_provider(): void
    {
        $provider = Provider::factory()->create();
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateUser::class)
            ->fillForm(['roles' => [Role::findByName('tecnico')->id]])
            ->assertFormFieldVisible('provider_id')
            ->fillForm([
                'name' => 'Técnico Uno',
                'email' => 'tecnico@example.com',
                'password' => 'una-clave-segura',
                'provider_id' => $provider->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::where('email', 'tecnico@example.com')->sole();
        $this->assertTrue($user->isTechnician());
        $this->assertSame($provider->id, $user->provider_id);
    }

    public function test_roles_seeder_does_not_overwrite_customized_roles(): void
    {
        Role::findByName('operador')->givePermissionTo('View:Profitability');

        $this->seed(RolesSeeder::class);

        $this->assertTrue(Role::findByName('operador')->hasPermissionTo('View:Profitability'));
    }
}
