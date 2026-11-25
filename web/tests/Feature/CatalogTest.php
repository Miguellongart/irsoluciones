<?php

namespace Tests\Feature;

use App\Livewire\Catalog;
use App\Models\Category;
use App\Models\Service;
use App\Support\ServiceSelection;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
    }

    public function test_catalog_has_the_31_official_categories(): void
    {
        $this->assertSame(31, Category::count());
        $this->assertSame(404, (int) Category::sum('expected_services'));
    }

    public function test_seeder_is_idempotent(): void
    {
        $services = Service::count();

        $this->seed(CatalogSeeder::class);

        $this->assertSame(31, Category::count());
        $this->assertSame($services, Service::count());
    }

    public function test_catalog_page_lists_every_active_category(): void
    {
        $response = $this->get(route('services'))->assertOk();

        Category::all()->each(fn (Category $category) => $response->assertSee($category->name));
        $response->assertSee('Desplegar todas');
    }

    public function test_search_ignores_accents_and_case(): void
    {
        Livewire::test(Catalog::class)
            ->set('search', 'ALBANIL')
            ->assertSee('Albañil general')
            ->set('search', 'albañil')
            ->assertSee('Albañil general');
    }

    public function test_search_canilla_finds_plumbing(): void
    {
        Livewire::test(Catalog::class)
            ->set('search', 'canilla')
            ->assertSee('Plomería y sanitarios')
            ->assertDontSee('Albañilería y construcción');
    }

    public function test_search_gotera_finds_roofs_and_humidity(): void
    {
        Livewire::test(Catalog::class)
            ->set('search', 'gotera')
            ->assertSee('Techos, zinguería e impermeabilización')
            ->assertSee('Humedad y aislaciones')
            ->assertDontSee('Electricidad');
    }

    public function test_services_from_different_categories_can_be_selected_and_persist_in_session(): void
    {
        $albanil = Service::where('name', 'Albañil general')->firstOrFail();
        $electricista = Service::where('name', 'Electricista a domicilio')->firstOrFail();

        Livewire::test(Catalog::class)
            ->set('selected', [$albanil->id, $electricista->id])
            ->assertSee('2 elegidos');

        $this->assertEqualsCanonicalizing([$albanil->id, $electricista->id], ServiceSelection::ids());

        Livewire::test(Catalog::class)->assertSet('selected', ServiceSelection::ids());
    }

    public function test_inactive_service_is_marked_as_to_be_confirmed(): void
    {
        Service::where('name', 'Albañil general')->update(['is_active' => false]);

        Livewire::test(Catalog::class)
            ->set('search', 'albañil general')
            ->assertSee('A consultar');
    }

    public function test_hidden_category_is_not_listed(): void
    {
        Category::where('name', 'Electricidad')->update(['is_active' => false]);

        Livewire::test(Catalog::class)->assertDontSee('Electricista a domicilio');
    }
}
