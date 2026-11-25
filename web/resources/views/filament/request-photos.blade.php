@php($photos = $getRecord()?->photos ?? collect())
<div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
    @foreach ($photos as $photo)
        @php($isHeic = preg_match('/\.(heic|heif)$/i', $photo->path))
        <a href="{{ route('admin.photos.show', $photo) }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-lg ring-1 ring-gray-950/10 dark:ring-white/10">
            @if ($isHeic)
                <div class="flex aspect-square w-full flex-col items-center justify-center gap-1 p-2 text-center text-xs text-gray-500">
                    <x-heroicon-o-arrow-down-tray class="size-6" />
                    Descargar foto (HEIC)
                </div>
            @else
                <img src="{{ route('admin.photos.show', $photo) }}" alt="Foto {{ $loop->iteration }}" class="aspect-square w-full object-cover" loading="lazy">
            @endif
        </a>
    @endforeach
</div>
