<?php

namespace Tests\Feature;

use App\Enums\BusinessNeed;
use App\Enums\Segment;
use App\Livewire\BusinessForm;
use App\Models\Category;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Notifications\NewServiceRequest;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class BusinessFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
        Notification::fake();
    }

    public function test_business_pages_render_with_their_form(): void
    {
        $this->get(route('business.companies'))->assertOk()->assertSee('Pedí una propuesta')->assertSeeLivewire(BusinessForm::class);
        $this->get(route('business.real-estate'))->assertOk()->assertSee('Inmobiliaria');
    }

    public function test_real_estate_lead_enters_the_pipeline(): void
    {
        $admin = User::factory()->create();
        $paint = Category::where('slug', 'pintura-y-terminaciones')->firstOrFail();

        Livewire::test(BusinessForm::class, ['segment' => 'inmobiliaria'])
            ->set('companyName', 'Inmobiliaria Ejemplo')
            ->set('contactName', 'Laura Díaz')
            ->set('phone', '11 3333-4444')
            ->set('email', 'laura@example.com')
            ->set('propertiesCount', 40)
            ->set('zones', 'Palermo y Belgrano')
            ->set('need', 'recurrente')
            ->set('interests', [$paint->id])
            ->set('privacy', true)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect();

        $request = ServiceRequest::with('categories')->sole();
        $this->assertSame(Segment::Inmobiliaria, $request->segment);
        $this->assertSame('Inmobiliaria Ejemplo', $request->company_name);
        $this->assertSame(40, $request->properties_count);
        $this->assertSame(BusinessNeed::Recurrente, $request->business_need);
        $this->assertTrue($request->categories->contains($paint));
        Notification::assertSentTo($admin, NewServiceRequest::class);
    }

    public function test_business_form_validates_required_fields(): void
    {
        Livewire::test(BusinessForm::class, ['segment' => 'empresa'])
            ->call('submit')
            ->assertHasErrors(['companyName', 'contactName', 'phone', 'email', 'zones', 'need', 'privacy']);
    }

    public function test_segment_cannot_be_tampered(): void
    {
        $this->expectException(\Exception::class);

        Livewire::test(BusinessForm::class, ['segment' => 'empresa'])->set('segment', 'hogar');
    }
}
