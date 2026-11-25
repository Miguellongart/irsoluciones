<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Service;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SeoGeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
    }

    public function test_llms_txt_lists_business_summary_and_every_category(): void
    {
        $service = Service::with('category')->firstOrFail();

        $response = $this->get('/llms.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/markdown; charset=UTF-8')
            ->assertSee('# '.config('irsoluciones.name'), false)
            ->assertSee(route('services.show', [$service->category, $service]), false);

        foreach (Category::active()->get() as $category) {
            $response->assertSee(route('services.category', $category), false);
        }
    }

    public function test_llms_txt_only_publishes_configured_contact_data(): void
    {
        config(['irsoluciones.whatsapp' => null, 'irsoluciones.coverage' => 'CABA']);

        $this->get('/llms.txt')
            ->assertSee('Zonas de cobertura: CABA')
            ->assertDontSee('WhatsApp: +');
    }

    public function test_help_page_publishes_faq_structured_data(): void
    {
        $data = $this->structuredData($this->get(route('help'))->assertOk());

        $this->assertContains('FAQPage', array_column($data, '@type'));
    }

    public function test_service_page_shows_faqs_and_links_to_the_organization(): void
    {
        $service = Service::with('category')->firstOrFail();

        $response = $this->get(route('services.show', [$service->category, $service]))
            ->assertOk()
            ->assertSee('Preguntas frecuentes sobre');

        $graph = collect($this->structuredData($response))->firstWhere('@graph')['@graph'];

        $this->assertSame(['Service', 'FAQPage'], array_column($graph, '@type'));
        $this->assertStringEndsWith('/#organization', $graph[0]['provider']['@id']);
    }

    public function test_category_page_lists_its_services_as_a_collection(): void
    {
        $category = Category::active()->has('services')->withCount('services')->firstOrFail();

        $collection = collect($this->structuredData($this->get(route('services.category', $category))->assertOk()))
            ->firstWhere('@type', 'CollectionPage');

        $this->assertSame($category->services_count, $collection['mainEntity']['numberOfItems']);
    }

    public function test_home_publishes_organization_and_website(): void
    {
        $graph = collect($this->structuredData($this->get(route('home'))))->firstWhere('@graph')['@graph'];

        $this->assertSame(['HomeAndConstructionBusiness', 'WebSite'], array_column($graph, '@type'));
    }

    public function test_layout_uses_self_hosted_fonts_and_links_every_category(): void
    {
        $response = $this->get(route('home'))
            ->assertDontSee('fonts.googleapis.com')
            ->assertSee('rel="preload"', false);

        foreach (Category::active()->get() as $category) {
            $response->assertSee(route('services.category', $category), false);
        }
    }

    public function test_private_pages_are_not_indexed(): void
    {
        $this->get(route('profile'))->assertSee('noindex', false);
        $this->get('/pagina-que-no-existe')->assertNotFound()->assertSee('noindex', false)->assertSee('No encontramos esta página');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function structuredData(TestResponse $response): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $response->getContent(), $matches);

        return array_map(fn (string $json): array => json_decode($json, true, flags: JSON_THROW_ON_ERROR), $matches[1]);
    }
}
