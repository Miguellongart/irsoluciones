<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Support\Faq;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * /llms.txt: resumen del sitio en Markdown para asistentes de IA (ChatGPT, Perplexity, Claude, Gemini).
 * Se arma con el catálogo y los datos de config: nunca publica algo que la web no diga.
 */
class LlmsController extends Controller
{
    public function __invoke(): Response
    {
        $name = config('irsoluciones.name');
        $categories = Category::active()->ordered()->with('services')->get();

        $lines = [
            '# '.$name,
            '',
            '> '.$name.' coordina servicios para el hogar, la empresa y la inmobiliaria en Argentina con prestadores independientes verificados. La persona elige uno o varios servicios, cuenta qué necesita (con fotos si quiere), recibe un presupuesto por WhatsApp y, si lo acepta, se coordina la visita.',
            '',
            '## Datos del negocio',
            '',
            '- Sitio: '.route('home'),
            '- Rubros: '.$categories->count().' categorías de servicios',
        ];

        foreach ([
            'Zonas de cobertura' => config('irsoluciones.coverage'),
            'Horario de atención' => config('irsoluciones.hours'),
            'WhatsApp' => config('irsoluciones.whatsapp') ? '+'.config('irsoluciones.whatsapp') : null,
            'Correo' => config('irsoluciones.email'),
        ] as $label => $value) {
            if ($value) {
                $lines[] = '- '.$label.': '.$value;
            }
        }

        array_push($lines,
            '',
            '## Cómo pedir un servicio',
            '',
            '1. Elegir uno o varios servicios en '.route('services').' (se pueden combinar categorías).',
            '2. Completar la solicitud con la descripción del trabajo y, si se quiere, hasta '.config('irsoluciones.max_photos').' fotos.',
            '3. Recibir el presupuesto por WhatsApp y, si se acepta, coordinar la visita con un prestador.',
            '4. Seguir el pedido en '.route('orders').' con el número de solicitud y el teléfono.',
            '',
            '- Empresas: '.route('business.companies'),
            '- Inmobiliarias: '.route('business.real-estate'),
            '- Ayuda y emergencias: '.route('help'),
            '',
            '## Preguntas frecuentes',
            '',
        );

        foreach (Faq::general() as [$question, $answer]) {
            array_push($lines, '### '.$question, '', $answer, '');
        }

        array_push($lines, '## Servicios', '');

        foreach ($categories as $category) {
            $lines[] = '### ['.$category->name.']('.route('services.category', $category).')';
            $lines[] = '';

            if ($category->services->isEmpty()) {
                $lines[] = '- Consulta general del rubro: se describe el trabajo en la solicitud.';
            }

            foreach ($category->services as $service) {
                $lines[] = '- ['.$service->name.']('.route('services.show', [$category, $service]).')'
                    .($service->description ? ': '.Str::squish($service->description) : '')
                    .($service->is_active ? '' : ' (a consultar según la zona)');
            }

            $lines[] = '';
        }

        array_push($lines,
            '## Privacidad',
            '',
            'Los datos y fotos se usan solo para coordinar el pedido. Política completa: '.route('legal.privacy'),
            '',
        );

        return response(implode("\n", $lines))
            ->header('Content-Type', 'text/markdown; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }
}
