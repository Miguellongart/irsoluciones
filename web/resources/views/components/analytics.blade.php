{{--
    Medición de conversiones. Solo se carga si hay un ID configurado en .env (IRS_GA4_ID / IRS_META_PIXEL_ID).
    window.irsTrack('lead' | 'contact', params) envía el evento a las herramientas activas.
--}}
@php
    $ga4 = config('irsoluciones.ga4_id');
    $pixel = config('irsoluciones.meta_pixel_id');
@endphp
@if ($ga4)
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode($ga4) }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag() { dataLayer.push(arguments); }
        gtag('js', new Date());
        gtag('config', @js($ga4));
    </script>
@endif
@if ($pixel)
    <script>
        !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
        fbq('init', @js($pixel));
        fbq('track', 'PageView');
    </script>
@endif
<script>
    window.irsTrack = function (event, params = {}) {
        const map = { lead: ['generate_lead', 'Lead'], contact: ['contact', 'Contact'] };
        const [gaEvent, pixelEvent] = map[event] || [event, null];
        try {
            if (window.gtag) { window.gtag('event', gaEvent, params); }
            if (window.fbq && pixelEvent) { window.fbq('track', pixelEvent, params); }
        } catch (e) {}
    };
</script>
