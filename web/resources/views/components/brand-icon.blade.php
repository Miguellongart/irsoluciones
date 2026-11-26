@props(['name'])
{{-- Logos simplificados de WhatsApp y redes sociales (Heroicons no trae marcas). --}}
<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" {{ $attributes->merge(['class' => 'size-5']) }}>
    @switch($name)
        @case('whatsapp')
            <path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" d="M3.6 20.4l1.2-4.1a8.4 8.4 0 1 1 3.1 3z" />
            <path fill="currentColor" d="M9.2 7.6c.3 0 .5.1.7.5l.8 1.8c.1.3 0 .5-.1.7l-.6.7c-.2.2-.2.4-.1.6a7 7 0 0 0 2.6 2.5c.2.1.4.1.6-.1l.7-.8c.2-.2.4-.3.7-.1l1.8.9c.3.1.4.3.4.6 0 .6-.3 1.4-1.2 1.8-.8.4-1.9.3-3.4-.4a10.5 10.5 0 0 1-4.1-3.9c-.7-1.3-.8-2.4-.3-3.4.4-.8 1-1.3 1.5-1.4z" />
            @break
        @case('instagram')
            <rect x="3.2" y="3.2" width="17.6" height="17.6" rx="5" fill="none" stroke="currentColor" stroke-width="1.9" />
            <circle cx="12" cy="12" r="4.1" fill="none" stroke="currentColor" stroke-width="1.9" />
            <circle cx="17.3" cy="6.7" r="1.2" fill="currentColor" />
            @break
        @case('facebook')
            <path fill="currentColor" d="M13.6 21.5v-7.6h2.6l.4-3.1h-3V8.9c0-.9.3-1.5 1.5-1.5h1.6V4.6c-.3 0-1.2-.1-2.3-.1-2.3 0-3.9 1.4-3.9 4v2.3H7.9v3.1h2.6v7.6z" />
            @break
        @case('tiktok')
            <path fill="currentColor" d="M16.4 3c.3 2.3 1.7 3.7 4 3.9V10a7.3 7.3 0 0 1-4-1.3v6.2a5.7 5.7 0 1 1-5.7-5.7l.9.1v3.2a2.5 2.5 0 1 0 1.7 2.4V3z" />
            @break
        @case('youtube')
            <path fill="currentColor" fill-rule="evenodd" d="M21.6 7.2a2.5 2.5 0 0 0-1.8-1.8C18.2 5 12 5 12 5s-6.2 0-7.8.4a2.5 2.5 0 0 0-1.8 1.8C2 8.8 2 12 2 12s0 3.2.4 4.8a2.5 2.5 0 0 0 1.8 1.8c1.6.4 7.8.4 7.8.4s6.2 0 7.8-.4a2.5 2.5 0 0 0 1.8-1.8c.4-1.6.4-4.8.4-4.8s0-3.2-.4-4.8zM10 15.1V8.9l5.3 3.1z" />
            @break
        @case('linkedin')
            <path fill="currentColor" fill-rule="evenodd" d="M4.5 3h15A1.5 1.5 0 0 1 21 4.5v15a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 19.5v-15A1.5 1.5 0 0 1 4.5 3zm2 7.4V18H9v-7.6zm1.3-4a1.45 1.45 0 1 0 0 2.9 1.45 1.45 0 0 0 0-2.9zm3.3 4V18h2.5v-4c0-1.1.4-1.9 1.5-1.9s1.4.8 1.4 1.9v4h2.5v-4.6c0-2.3-1.2-3.2-2.9-3.2-1.2 0-2 .6-2.5 1.3v-1.1z" />
            @break
        @case('x')
            <path fill="currentColor" d="M3.5 3.5h5l12 17h-5z" />
            <path fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" d="M20 3.8l-6.6 7.4M10.6 13 4 20.2" />
            @break
    @endswitch
</svg>
