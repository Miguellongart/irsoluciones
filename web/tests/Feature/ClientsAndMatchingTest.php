<?php

namespace Tests\Feature;

use App\Filament\Resources\Clients\Pages\EditClient;
use App\Filament\Resources\Clients\Pages\ListClients;
use App\Filament\Resources\ServiceRequests\Pages\EditServiceRequest;
use App\Models\Category;
use App\Models\Client;
use App\Models\Provider;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\ProviderMatcher;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClientsAndMatchingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
    }

    public function test_requests_with_the_same_phone_share_a_client(): void
    {
        $first = ServiceRequest::factory()->create(['phone' => '11 2345-6789', 'contact_name' => 'Ana']);
        $second = ServiceRequest::factory()->create(['phone' => '011 15 2345-6789', 'contact_name' => 'Ana P.', 'email' => 'ana@example.com']);

        $this->assertSame($first->client_id, $second->client_id);
        $this->assertSame(1, Client::count());
        $this->assertSame('Ana', Client::sole()->name);
        $this->assertSame(2, Client::sole()->serviceRequests()->count());
    }

    public function test_admin_can_list_and_open_clients(): void
    {
        $this->actingAs(User::factory()->create());
        $request = ServiceRequest::factory()->create();

        Livewire::test(ListClients::class)->assertCanSeeTableRecords([$request->client]);
        Livewire::test(EditClient::class, ['record' => $request->client->getRouteKey()])->assertOk()->assertSee($request->client->name);
    }

    public function test_providers_of_the_right_trade_and_zone_are_suggested_first(): void
    {
        $electricity = Category::where('slug', 'electricidad')->firstOrFail();
        $plumbing = Category::where('slug', 'plomeria-y-sanitarios')->firstOrFail();
        $service = Service::where('name', 'Electricista a domicilio')->firstOrFail();

        $plumber = Provider::factory()->create(['name' => 'Plomero']);
        $plumber->categories()->attach($plumbing);

        $electricianFar = Provider::factory()->create(['name' => 'Electricista lejos', 'coverage_zones' => 'Zona Norte']);
        $electricianFar->categories()->attach($electricity);

        $electricianNear = Provider::factory()->create(['name' => 'Electricista cerca', 'coverage_zones' => 'Quilmes, Bernal']);
        $electricianNear->categories()->attach($electricity);

        $inactive = Provider::factory()->create(['name' => 'Inactivo', 'is_active' => false]);
        $inactive->categories()->attach($electricity);

        $ranked = ProviderMatcher::rank([$service->id], [], 'Quilmes Oeste')->pluck('provider.name')->all();

        $this->assertSame(['Electricista cerca', 'Electricista lejos', 'Plomero'], $ranked);

        $options = ProviderMatcher::options([$service->id], [], 'Quilmes');
        $this->assertArrayHasKey($electricianNear->id, $options['Sugeridos para este pedido']);
        $this->assertArrayHasKey($plumber->id, $options['Otros prestadores']);
    }

    public function test_request_edit_page_links_to_client_and_suggests_providers(): void
    {
        $this->actingAs(User::factory()->create());
        $provider = Provider::factory()->create(['name' => 'Albañil Verificado']);
        $provider->categories()->attach(Category::where('slug', 'albanileria-y-construccion')->first());
        $request = ServiceRequest::factory()->create();
        $request->services()->attach(Service::where('name', 'Albañil general')->first());

        Livewire::test(EditServiceRequest::class, ['record' => $request->getRouteKey()])
            ->assertOk()
            ->assertSee('Ver ficha del cliente')
            ->assertSee('Primero aparecen los que trabajan el rubro');
    }
}
