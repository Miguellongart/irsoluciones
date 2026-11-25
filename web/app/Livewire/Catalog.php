<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Service;
use App\Support\CatalogSearch;
use App\Support\ServiceSelection;
use App\Support\StructuredData;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts::app')]
class Catalog extends Component
{
    /**
     * Categoría fija cuando se entra por /servicios/{categoria} (página indexable).
     */
    public ?Category $category = null;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    /** @var array<int, int|string> */
    public array $selected = [];

    /** @var array<int, int> */
    public array $selectedCategories = [];

    public function mount(?Category $category = null): void
    {
        abort_if($category?->exists && ! $category->is_active, 404);

        $this->category = $category?->exists ? $category : null;
        $this->selected = ServiceSelection::ids();
        $this->selectedCategories = ServiceSelection::categoryIds();
    }

    public function updatedSelected(): void
    {
        ServiceSelection::set($this->selected);
        $this->selected = ServiceSelection::ids();
    }

    public function toggleCategory(int $categoryId): void
    {
        ServiceSelection::toggleCategory($categoryId);
        $this->selectedCategories = ServiceSelection::categoryIds();
    }

    public function clearSearch(): void
    {
        $this->search = '';
    }

    public function clearSelection(): void
    {
        ServiceSelection::clear();
        $this->selected = [];
        $this->selectedCategories = [];
    }

    public function render(): View
    {
        $isSearching = $this->category === null && mb_strlen(trim($this->search)) >= 2;

        $categories = $this->category
            ? collect([$this->category])
            : Category::active()->ordered()->get();

        $servicesQuery = Service::query()
            ->whereIn('category_id', $categories->pluck('id'))
            ->orderBy('sort_order')
            ->orderBy('name');

        if ($isSearching) {
            $servicesQuery->search($this->search);
        }

        $servicesByCategory = $servicesQuery->get()->groupBy('category_id');

        if ($isSearching) {
            $words = CatalogSearch::words($this->search);
            $categories = $categories->filter(
                fn (Category $category): bool => $servicesByCategory->has($category->id) || CatalogSearch::categoryMatches($category, $words),
            );
        }

        return view('livewire.catalog', [
            'categories' => $categories->values(),
            'servicesByCategory' => $servicesByCategory,
            'isSearching' => $isSearching,
            'startOpen' => $isSearching || $this->category !== null,
            'matchCount' => $isSearching ? $servicesByCategory->flatten()->count() : null,
            'totalCategories' => Category::active()->count(),
            'totalServices' => Service::whereIn('category_id', Category::active()->pluck('id'))->count(),
            'selectedCount' => count($this->selected) + count($this->selectedCategories),
            'intro' => $this->category ? $this->pageDescription() : null,
        ])->title($this->pageTitle())
            ->layoutData([
                'description' => $this->pageDescription(),
                'canonical' => $this->category ? route('services.category', $this->category) : route('services'),
                'breadcrumbs' => $this->category ? [
                    ['name' => 'Servicios', 'url' => route('services')],
                    ['name' => $this->category->name, 'url' => route('services.category', $this->category)],
                ] : null,
                'jsonLd' => $this->category ? $this->categoryStructuredData($servicesByCategory->get($this->category->id, collect())) : null,
            ]);
    }

    /**
     * Página de categoría como colección de servicios (schema.org), con un enlace a cada servicio.
     *
     * @param  Collection<int, Service>  $services
     * @return array<string, mixed>
     */
    private function categoryStructuredData(Collection $services): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $this->category->name,
            'description' => $this->pageDescription(),
            'url' => route('services.category', $this->category),
            'inLanguage' => 'es-AR',
            'isPartOf' => ['@id' => StructuredData::websiteId()],
            'about' => ['@id' => StructuredData::organizationId()],
            'mainEntity' => [
                '@type' => 'ItemList',
                'numberOfItems' => $services->count(),
                'itemListElement' => $services->values()->map(fn (Service $service, int $index): array => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $service->name,
                    'url' => route('services.show', [$this->category, $service]),
                ])->all(),
            ],
        ];
    }

    private function pageTitle(): string
    {
        if (! $this->category) {
            return 'Servicios para el hogar';
        }

        $coverage = config('irsoluciones.coverage');

        return $this->category->name.($coverage ? ' en '.$coverage : '');
    }

    private function pageDescription(): string
    {
        if (! $this->category) {
            return 'Todos los servicios para tu hogar, empresa o inmobiliaria: elegí uno o varios y pedí presupuesto.';
        }

        if ($this->category->description) {
            return $this->category->description;
        }

        $examples = $this->category->services()->active()->limit(4)->pluck('name');

        return 'Pedí presupuesto de '.mb_strtolower($this->category->name)
            .($examples->isNotEmpty() ? ': '.$examples->join(', ').' y más.' : '.')
            .' Coordinamos un prestador verificado.';
    }
}
