<?php

namespace Tests\Feature;

use App\Enums\RequestStatus;
use App\Filament\Pages\Board;
use App\Filament\Pages\Profitability;
use App\Filament\Resources\ServiceRequests\Pages\EditServiceRequest;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Provider;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\ProfitabilityReport;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WebFinishTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CatalogSeeder::class, RolesSeeder::class]);
    }

    public function test_quote_total_is_calculated_from_its_items(): void
    {
        $request = ServiceRequest::factory()->create();

        $request->update([
            'status' => RequestStatus::Cotizado,
            'quote_items' => [
                ['concept' => 'Mano de obra', 'amount' => 40000],
                ['concept' => 'Materiales', 'amount' => '15500'],
            ],
        ]);

        $this->assertSame(55500.0, (float) $request->fresh()->quoted_amount);
    }

    public function test_quote_page_shows_items_but_no_private_contact_data(): void
    {
        $request = ServiceRequest::factory()->create([
            'contact_name' => 'Laura Gómez',
            'phone' => '11 4444-5555',
            'address' => 'Calle Falsa 123',
        ]);
        $request->update([
            'status' => RequestStatus::Cotizado,
            'quote_items' => [['concept' => 'Cambio de cuerito', 'amount' => 18000]],
            'quote_notes' => 'Incluye materiales.',
        ]);

        $this->get(route('orders.quote', $request->public_token))
            ->assertOk()
            ->assertSee('Laura Gómez')
            ->assertSee('Cambio de cuerito')
            ->assertSee('Incluye materiales.')
            ->assertSee($request->code)
            ->assertDontSee('Calle Falsa 123')
            ->assertDontSee('4444');

        $this->get(route('orders.show', $request->public_token))->assertSee('Ver presupuesto');
    }

    public function test_quote_page_is_not_available_before_quoting(): void
    {
        $request = ServiceRequest::factory()->create(['quoted_amount' => 1000]);

        $this->get(route('orders.quote', $request->public_token))->assertNotFound();
        $this->get(route('orders.show', $request->public_token))->assertDontSee('Ver presupuesto');
    }

    public function test_operator_cannot_see_finances_users_or_delete(): void
    {
        $operator = User::factory()->operator()->create();
        $request = ServiceRequest::factory()->create();
        $this->actingAs($operator);

        $this->get(Profitability::getUrl())->assertForbidden();
        $this->get(ListUsers::getUrl())->assertForbidden();
        $this->get(Board::getUrl())->assertOk();

        $this->assertFalse($operator->can('delete', $request));
        $this->assertTrue($operator->can('update', $request));
        $this->assertFalse($operator->can('update', Service::first()));

        Livewire::test(EditServiceRequest::class, ['record' => $request->getRouteKey()])
            ->assertActionHidden('delete')
            ->assertFormFieldHidden('provider_cost');
    }

    public function test_admin_can_create_an_operator(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $this->get(Profitability::getUrl())->assertOk();

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Operador Uno',
                'email' => 'operador@example.com',
                'password' => 'una-clave-segura',
                'roles' => [Role::findByName('operador')->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertFalse(User::where('email', 'operador@example.com')->sole()->isAdmin());
    }

    public function test_profitability_splits_jobs_by_category_and_provider(): void
    {
        $provider = Provider::factory()->create(['name' => 'Juan']);
        $electric = Service::where('name', 'Electricista a domicilio')->firstOrFail();
        $roofs = Service::where('name', 'Reparación de techos de chapa')->firstOrFail();

        $request = ServiceRequest::factory()->create();
        $request->services()->attach([$electric->id, $roofs->id]);
        $request->update(['status' => RequestStatus::Cerrado, 'provider_id' => $provider->id, 'final_amount' => 100000, 'provider_cost' => 60000]);

        $report = ProfitabilityReport::build(now()->startOfMonth());

        $this->assertSame(40000.0, $report['totals']['margin']);
        $this->assertSame(40.0, $report['totals']['margin_pct']);
        $this->assertCount(2, $report['by_category']);
        $this->assertSame(20000.0, $report['by_category'][0]['margin']);
        $this->assertSame('Juan', $report['by_provider'][0]['name']);
        $this->assertSame(0, $report['missing_amounts']);
    }

    public function test_board_moves_requests_and_asks_for_data_when_needed(): void
    {
        $this->actingAs(User::factory()->create());
        $request = ServiceRequest::factory()->create();

        Livewire::test(Board::class)
            ->assertSee($request->code)
            ->call('moveTo', $request->id, 'cotizado')
            ->assertActionMounted('quote')
            ->fillForm(['quoted_amount' => 30000])
            ->callMountedAction();

        $this->assertSame(RequestStatus::Cotizado, $request->fresh()->status);
        $this->assertSame(30000.0, (float) $request->fresh()->quoted_amount);

        Livewire::test(Board::class)->call('moveTo', $request->id, 'confirmado');
        $this->assertSame(RequestStatus::Confirmado, $request->fresh()->status);

        Livewire::test(Board::class)
            ->call('moveTo', $request->id, 'cancelado')
            ->assertActionMounted('cancel')
            ->fillForm(['cancel_reason' => 'No respondió'])
            ->callMountedAction();

        $this->assertSame(RequestStatus::Cancelado, $request->fresh()->status);
        $this->assertSame('No respondió', $request->fresh()->cancel_reason);
    }

    public function test_analytics_load_only_when_configured(): void
    {
        $this->get(route('home'))->assertDontSee('googletagmanager.com', false)->assertDontSee('fbevents.js', false);

        config(['irsoluciones.ga4_id' => 'G-TEST123', 'irsoluciones.meta_pixel_id' => '123456']);

        $this->get(route('home'))->assertSee('googletagmanager.com/gtag/js?id=G-TEST123', false)->assertSee('fbevents.js', false);
        $this->get(route('legal.privacy'))->assertSee('Medición y cookies');
    }

    public function test_pwa_files_are_published(): void
    {
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));
        $this->assertSame('/', json_decode(file_get_contents(public_path('manifest.webmanifest')), true)['scope']);
    }
}
