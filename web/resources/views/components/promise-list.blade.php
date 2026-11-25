@props(['title' => null, 'items'])
{{-- Lista editorial de compromisos: dos columnas con filetes, sin tarjetas. --}}
<section {{ $attributes }}>
    @if ($title)
        <h2 class="section-title">{{ $title }}</h2>
    @endif
    <ul @class(['grid border-t border-ink/15 sm:grid-cols-2 sm:gap-x-12', 'mt-6' => $title])>
        @foreach ($items as $item)
            <li class="flex gap-4 border-b border-line py-5">
                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-violet/10 text-brand-violet">
                    <x-dynamic-component :component="'heroicon-o-'.$item['icon']" class="size-5" />
                </span>
                <div>
                    <h3 class="font-display text-lg leading-snug font-bold">{{ $item['title'] }}</h3>
                    <p class="mt-1 text-[15px] text-muted">{{ $item['text'] }}</p>
                </div>
            </li>
        @endforeach
    </ul>
</section>
