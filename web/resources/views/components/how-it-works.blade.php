@props(['title', 'steps'])
{{-- Banda azul profunda con los pasos numerados: el número es la secuencia real del proceso. --}}
<section {{ $attributes->class('relative isolate -mx-4 overflow-hidden bg-brand-deep px-5 py-10 text-white md:mx-0 md:rounded-[2rem] md:px-10 md:py-14') }}>
    <div class="brand-ring -top-40 -right-32 size-96 border-[36px] border-brand-cyan/15"></div>
    <h2 class="section-title relative">{{ $title }}</h2>
    <ol class="relative mt-8 grid gap-8 md:grid-cols-3 md:gap-10">
        @foreach ($steps as [$stepTitle, $stepText])
            <li class="relative flex gap-5 md:block">
                <span class="font-display text-6xl leading-none font-extrabold text-brand-cyan tabular-nums md:text-7xl" aria-hidden="true">{{ $loop->iteration }}</span>
                @unless ($loop->last)
                    <span class="absolute top-9 right-0 left-20 hidden h-px bg-white/20 md:block" aria-hidden="true"></span>
                @endunless
                <div class="md:mt-5">
                    <h3 class="text-lg font-bold"><span class="sr-only">Paso {{ $loop->iteration }}: </span>{{ $stepTitle }}</h3>
                    <p class="mt-1 text-[15px] text-white/85">{{ $stepText }}</p>
                </div>
            </li>
        @endforeach
    </ol>
</section>
