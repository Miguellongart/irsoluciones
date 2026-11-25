<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        $categories = Category::active()->ordered()->with('services')->get();

        $urls = collect([
            ['loc' => route('home'), 'priority' => '1.0', 'lastmod' => null],
            ['loc' => route('services'), 'priority' => '0.9', 'lastmod' => null],
            ['loc' => route('business.companies'), 'priority' => '0.8', 'lastmod' => null],
            ['loc' => route('business.real-estate'), 'priority' => '0.8', 'lastmod' => null],
            ['loc' => route('help'), 'priority' => '0.5', 'lastmod' => null],
        ]);

        foreach ($categories as $category) {
            $urls->push([
                'loc' => route('services.category', $category),
                'priority' => '0.8',
                'lastmod' => $category->updated_at,
            ]);

            foreach ($category->services as $service) {
                $urls->push([
                    'loc' => route('services.show', [$category, $service]),
                    'priority' => '0.7',
                    'lastmod' => $service->updated_at,
                ]);
            }
        }

        return response()
            ->view('sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $lines = app()->environment('production')
            ? ['User-agent: *', 'Disallow: /admin', 'Disallow: /solicitar', 'Disallow: /pedidos/', 'Disallow: /perfil', 'Disallow: /livewire', '', 'Sitemap: '.route('sitemap')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
