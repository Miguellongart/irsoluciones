<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Service;

/**
 * Preguntas frecuentes. Una sola fuente para la página de Ayuda, las páginas de servicio,
 * los datos estructurados (FAQPage) y /llms.txt, así nunca se contradicen.
 * Solo describe cómo funciona el servicio: no incluye precios, plazos ni cifras.
 */
class Faq
{
    /**
     * @return array<int, array{0: string, 1: string}>
     */
    public static function general(): array
    {
        $name = config('irsoluciones.name');

        return [
            ['¿Cuánto cuesta pedir un presupuesto?', 'Pedir un presupuesto no tiene costo. Si el trabajo requiere una visita de diagnóstico con cargo, te lo avisamos antes de coordinarla.'],
            ['¿Quién hace el trabajo?', self::whoDoesTheWork()],
            ['¿Puedo pedir varios servicios juntos?', 'Sí. En «Servicios» podés marcar todos los que necesites, aunque sean de categorías distintas, y enviarlos en una sola solicitud.'],
            ['¿Cómo sigo mi pedido?', 'Al enviar la solicitud te damos un número (por ejemplo SOL-'.now()->format('Y').'-000001). En «Pedidos» lo consultás con ese número y tu teléfono.'],
            ['¿Qué pasa con mis datos y fotos?', 'Los usamos solo para coordinar tu pedido. Las fotos se guardan en un espacio privado al que solo accede el equipo de '.$name.'.'],
            ['¿Qué significa «A consultar»?', 'Es un servicio que por ahora no tenemos garantizado en todas las zonas. Podés pedirlo igual y te confirmamos si podemos hacerlo.'],
        ];
    }

    /**
     * Preguntas de una página de servicio, armadas con los datos del catálogo.
     *
     * @return array<int, array{0: string, 1: string}>
     */
    public static function forService(Service $service, Category $category): array
    {
        $serviceName = mb_strtolower($service->name);
        $coverage = config('irsoluciones.coverage');

        $faqs = [
            ['¿Cómo pido presupuesto de '.$serviceName.'?', 'Tocá «Solicitar este servicio», contanos qué necesitás y, si podés, sumá fotos. Te enviamos el presupuesto por WhatsApp y, si lo aceptás, coordinamos la visita con un prestador.'],
            ['¿Quién hace el trabajo?', self::whoDoesTheWork()],
        ];

        if ($coverage) {
            $faqs[] = ['¿En qué zonas trabajan?', 'Coordinamos trabajos en '.$coverage.'.'];
        }

        if (! $service->is_active) {
            $faqs[] = ['¿Está disponible en mi zona?', 'Este servicio está sujeto a disponibilidad. Podés pedirlo y te confirmamos si lo podemos realizar en tu zona.'];
        }

        $faqs[] = ['¿Puedo sumar otros trabajos al mismo pedido?', 'Sí. Podés agregar otros servicios de '.mb_strtolower($category->name).' o de cualquier otra categoría y enviarlos juntos en una sola solicitud.'];
        $faqs[] = ['¿Cuánto cuesta pedir el presupuesto?', 'Pedir un presupuesto no tiene costo. El precio del trabajo depende de cada caso y te lo pasamos antes de coordinar la visita.'];

        return $faqs;
    }

    private static function whoDoesTheWork(): string
    {
        return 'Prestadores independientes que verificamos con una ficha de 8 controles: identidad y CUIT, experiencia, referencias, matrículas cuando corresponden, seguros, presupuestos por escrito, zona de cobertura y procedimiento ante reclamos.';
    }
}
