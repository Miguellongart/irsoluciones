<?php

namespace Tests\Feature;

use App\Filament\Resources\ServiceRequests\Pages\EditServiceRequest;
use App\Filament\Resources\ServiceRequests\Pages\ListServiceRequests;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Models\RequestPhoto;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_the_panel(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/service-requests')->assertRedirect('/admin/login');
    }

    public function test_guests_cannot_see_request_photos(): void
    {
        Storage::fake('local');
        $request = ServiceRequest::factory()->create();
        $photo = RequestPhoto::create(['service_request_id' => $request->id, 'path' => 'request-photos/1/a.jpg']);

        $this->get(route('admin.photos.show', $photo))->assertRedirect('/admin/login');
    }

    public function test_admin_sees_dashboard_and_requests(): void
    {
        $this->seed(CatalogSeeder::class);
        $this->actingAs(User::factory()->create());
        $request = ServiceRequest::factory()->create();

        $this->get('/admin')->assertOk();

        Livewire::test(ListServiceRequests::class)
            ->assertCanSeeTableRecords([$request]);

        Livewire::test(EditServiceRequest::class, ['record' => $request->getRouteKey()])
            ->assertOk()
            ->assertSee($request->code);
    }

    public function test_admin_can_deactivate_a_service(): void
    {
        $this->seed(CatalogSeeder::class);
        $this->actingAs(User::factory()->create());
        $service = Service::firstOrFail();

        Livewire::test(ListServices::class)
            ->callTableBulkAction('deactivate', [$service]);

        $this->assertFalse($service->fresh()->is_active);
    }
}
