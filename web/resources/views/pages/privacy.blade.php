<x-layouts::app title="Política de privacidad">
    <article class="card mx-auto max-w-2xl space-y-4 p-5 text-[15px] leading-relaxed [&_h2]:mt-6 [&_h2]:text-lg [&_h2]:font-bold [&_p]:text-ink/85">
        <h1 class="page-title">Política de privacidad</h1>
        <x-legal-draft-notice />

        <h2>Qué datos pedimos</h2>
        <p>Nombre, teléfono, correo (opcional), localidad, dirección (opcional), la descripción del trabajo y las fotos que decidas adjuntar.</p>

        <h2>Para qué los usamos</h2>
        <p>Únicamente para responder tu solicitud: contactarte, preparar un presupuesto y coordinar la visita con el prestador asignado. No vendemos ni cedemos tus datos para publicidad.</p>

        <h2>Con quién los compartimos</h2>
        <p>Solo con el prestador que realice el trabajo, y solo los datos necesarios para hacerlo (nombre, teléfono, dirección y detalle del pedido).</p>

        <h2>Dónde se guardan</h2>
        <p>En nuestros servidores, con acceso restringido al equipo de {{ config('irsoluciones.name') }}. Las fotos se guardan en un espacio privado que no es accesible públicamente.</p>

        @if (config('irsoluciones.ga4_id') || config('irsoluciones.meta_pixel_id'))
            <h2>Medición y cookies</h2>
            <p>Usamos {{ collect([config('irsoluciones.ga4_id') ? 'Google Analytics' : null, config('irsoluciones.meta_pixel_id') ? 'el píxel de Meta' : null])->filter()->join(' y ') }} para saber cuántas personas visitan la web y cuántas envían una solicitud. Estas herramientas usan cookies y no reciben tu nombre, teléfono, correo ni dirección. Podés bloquearlas desde la configuración de tu navegador.</p>

        @endif
        <h2>Tus derechos</h2>
        <p>Podés pedir acceder, corregir o eliminar tus datos en cualquier momento, conforme a la Ley 25.326 de Protección de los Datos Personales.@if (config('irsoluciones.email')) Escribinos a <a class="font-semibold text-brand underline" href="mailto:{{ config('irsoluciones.email') }}">{{ config('irsoluciones.email') }}</a>.@endif</p>
        <p class="text-sm text-muted">La Agencia de Acceso a la Información Pública, en su carácter de Órgano de Control de la Ley N.º 25.326, tiene la atribución de atender las denuncias y reclamos que interpongan quienes resulten afectados en sus derechos por incumplimiento de las normas vigentes en materia de protección de datos personales.</p>
    </article>
</x-layouts::app>
