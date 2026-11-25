<x-layouts::app title="Términos y condiciones">
    <article class="card mx-auto max-w-2xl space-y-4 p-5 text-[15px] leading-relaxed [&_h2]:mt-6 [&_h2]:text-lg [&_h2]:font-bold [&_p]:text-ink/85">
        <h1 class="page-title">Términos y condiciones</h1>
        <x-legal-draft-notice />

        <h2>Qué hace {{ config('irsoluciones.name') }}</h2>
        <p>Recibimos tu pedido, lo evaluamos y lo coordinamos con prestadores independientes de nuestra red. Enviar una solicitud no genera ningún compromiso de contratación ni costo.</p>

        <h2>Presupuestos</h2>
        <p>Todo trabajo comienza solo después de que aceptes un presupuesto. El precio final puede variar si, al inspeccionar, aparecen trabajos no previstos; en ese caso te consultamos antes de continuar.</p>

        <h2>Disponibilidad</h2>
        <p>Los servicios marcados «A consultar» y los pedidos urgentes dependen de la disponibilidad de prestadores en tu zona. Te confirmamos antes de coordinar.</p>

        <h2>Seguridad</h2>
        <p>Los trabajos de gas y electricidad que lo requieran se realizan con profesionales matriculados. {{ config('irsoluciones.name') }} no es un servicio de emergencias.</p>

        <h2>Reclamos</h2>
        <p>Si algo no salió como esperabas, comunicate con nosotros indicando tu número de solicitud y lo gestionamos con el prestador.</p>
    </article>
</x-layouts::app>
