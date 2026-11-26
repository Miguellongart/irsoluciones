<?php

namespace Tests\Feature;

use App\Filament\Pages\BusinessSettings;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BusinessSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CatalogSeeder::class, RolesSeeder::class]);
    }

    private function saveSettings(array $data): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(BusinessSettings::class)
            ->fillForm($data)
            ->call('save')
            ->assertHasNoFormErrors();
    }

    public function test_only_admins_can_open_the_business_settings(): void
    {
        $this->actingAs(User::factory()->create())->get(BusinessSettings::getUrl())->assertOk();
        $this->actingAs(User::factory()->operator()->create())->get(BusinessSettings::getUrl())->assertForbidden();
    }

    public function test_whatsapp_number_and_message_from_the_panel_are_used_on_the_web_and_api(): void
    {
        $this->saveSettings([
            'whatsapp' => '011 15 2345-6789',
            'whatsapp_message' => 'Hola, quiero un presupuesto.',
            'whatsapp_button' => true,
        ]);

        $this->assertSame('5491123456789', Setting::where('key', 'whatsapp')->value('value'));

        $link = 'https://wa.me/5491123456789?text='.rawurlencode('Hola, quiero un presupuesto.');

        $this->get('/')->assertOk()->assertSee($link, false)->assertSee('Escribinos');
        $this->get('/ayuda')->assertSee($link, false);
        $this->getJson('/api/v1/bootstrap')
            ->assertJsonPath('data.business.whatsapp', '5491123456789')
            ->assertJsonPath('data.business.whatsapp_message', 'Hola, quiero un presupuesto.');
    }

    public function test_floating_button_can_be_hidden_and_never_shows_while_ordering(): void
    {
        $this->saveSettings(['whatsapp' => '11 2345-6789', 'whatsapp_button' => true]);

        $this->get('/solicitar')->assertDontSee('Escribinos');

        $this->saveSettings(['whatsapp' => '11 2345-6789', 'whatsapp_button' => false]);

        $this->get('/')->assertDontSee('Escribinos');
    }

    public function test_invalid_whatsapp_and_social_urls_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(BusinessSettings::class)
            ->fillForm(['whatsapp' => '123', 'social_instagram' => 'no-es-un-enlace'])
            ->call('save')
            ->assertHasFormErrors(['whatsapp', 'social_instagram']);

        $this->assertSame(0, Setting::count());
    }

    public function test_social_links_are_shown_and_empty_ones_are_hidden(): void
    {
        $this->saveSettings([
            'social_instagram' => 'https://instagram.com/irsoluciones',
            'social_facebook' => '',
        ]);

        $this->get('/')
            ->assertSee('https://instagram.com/irsoluciones', false)
            ->assertSee('aria-label="Redes sociales"', false)
            ->assertDontSee('<span class="sr-only">Facebook</span>', false);

        $this->getJson('/api/v1/bootstrap')->assertJsonPath('data.business.socials.instagram', 'https://instagram.com/irsoluciones');
    }

    public function test_clearing_a_field_in_the_panel_hides_it_even_if_the_env_has_a_value(): void
    {
        config(['irsoluciones.email' => 'env@example.com']);

        $this->saveSettings(['email' => '']);

        $this->get('/ayuda')->assertDontSee('env@example.com');
    }
}
