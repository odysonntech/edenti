@props([
    'src',
    'type' => null,
    'title' => 'Preview',
    'subtitle' => '',
    'poster' => '',
    'href' => '',
    'variant' => 'compact', // 'full' | 'compact'
])

@php
    $resolvedType = $type ?: \App\Support\MediaPreview::detectType($src);
    $payloadJson = $src
        ? \App\Support\MediaPreview::jsonPayload($src, $resolvedType, $title, $subtitle, $poster, $href)
        : '{}';
@endphp

@if($src && $resolvedType)
    @if($variant === 'full')
        {{-- MODO COMPLETO (Página de detalle de librería / panel de moderación) --}}
        @if($resolvedType === 'video')
            <div class="bg-zinc-950 border border-zinc-200 rounded-2xl overflow-hidden">
                <div class="flex items-center justify-between px-4 py-2.5 bg-zinc-900/90 border-b border-zinc-800">
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-black uppercase tracking-wider text-[#8be836]">
                        <i data-lucide="video" class="w-3.5 h-3.5"></i>
                        <span>Video Preview de la Librería</span>
                    </span>
                    <button
                        type="button"
                        onclick='window.openMediaPreview({!! $payloadJson !!})'
                        class="inline-flex items-center gap-1 text-[11px] font-bold text-zinc-300 hover:text-white cursor-pointer"
                    >
                        <i data-lucide="maximize-2" class="w-3.5 h-3.5"></i>
                        <span>Ampliar</span>
                    </button>
                </div>
                <div class="bg-black">
                    <video
                        controls
                        playsinline
                        preload="metadata"
                        @if($poster) poster="{{ $poster }}" @endif
                        class="w-full max-h-[340px] object-contain bg-black"
                        src="{{ $src }}"
                    >
                        Tu navegador no soporta la reproducción de video.
                    </video>
                </div>
            </div>
        @elseif($resolvedType === 'image')
            <div class="bg-zinc-50 border border-zinc-200 rounded-2xl p-3.5 space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-zinc-500 uppercase tracking-wider">
                        <i data-lucide="image" class="w-3.5 h-3.5"></i>
                        <span>Vista Previa Visual</span>
                    </span>
                    <button
                        type="button"
                        onclick='window.openMediaPreview({!! $payloadJson !!})'
                        class="inline-flex items-center gap-1 text-[11px] font-bold text-zinc-700 hover:text-zinc-950 cursor-pointer"
                    >
                        <i data-lucide="maximize-2" class="w-3.5 h-3.5"></i>
                        <span>Ver en grande</span>
                    </button>
                </div>
                <button
                    type="button"
                    onclick='window.openMediaPreview({!! $payloadJson !!})'
                    class="block w-full aspect-video rounded-xl overflow-hidden bg-zinc-900 border border-zinc-200 relative group cursor-pointer"
                >
                    <img src="{{ $src }}" alt="{{ $title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                    <span class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                        <span class="px-3 py-1.5 rounded-full bg-white text-zinc-950 text-xs font-black inline-flex items-center gap-1.5">
                            <i data-lucide="zoom-in" class="w-3.5 h-3.5"></i> Ampliar imagen
                        </span>
                    </span>
                </button>
            </div>
        @else
            {{-- Audio --}}
            <div class="bg-zinc-50 border border-zinc-200 rounded-2xl p-4 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-zinc-500 uppercase tracking-wider">
                        <i data-lucide="music" class="w-3.5 h-3.5 text-zinc-700"></i>
                        <span>Audio Demo Principal</span>
                    </span>
                    <button
                        type="button"
                        onclick='window.openMediaPreview({!! $payloadJson !!})'
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-zinc-900 hover:bg-black text-[#8be836] text-[10px] font-black cursor-pointer"
                        title="Abrir en reproductor flotante"
                    >
                        <i data-lucide="play" class="w-3 h-3 fill-current"></i>
                        <span>Reproductor Flotante</span>
                    </button>
                </div>
                <audio controls preload="metadata" class="w-full h-10" src="{{ $src }}">
                    Tu navegador no soporta el reproductor de audio.
                </audio>
            </div>
        @endif
    @else
        {{-- MODO COMPACTO (Filas de ítems en tienda, gestión de creador y moderación admin) --}}
        @if($resolvedType === 'video')
            <button
                type="button"
                onclick='window.openMediaPreview({!! $payloadJson !!})'
                onmouseenter="window.playEdentiHoverVideo(this.querySelector('video'))"
                onmouseleave="window.stopEdentiHoverVideo(this.querySelector('video'))"
                class="group/vid relative inline-flex items-center gap-2.5 pr-3 pl-1.5 py-1 rounded-xl bg-zinc-950 hover:bg-black text-white border border-zinc-800 transition-all cursor-pointer"
                title="Reproducir video preview"
            >
                <span class="w-16 h-10 rounded-lg overflow-hidden bg-black relative flex-shrink-0 block">
                    <video
                        src="{{ $src }}"
                        @if($poster) poster="{{ $poster }}" @endif
                        muted
                        loop
                        playsinline
                        preload="metadata"
                        class="w-full h-full object-cover"
                    ></video>
                    <span class="absolute inset-0 bg-black/35 group-hover/vid:bg-black/15 flex items-center justify-center transition-colors">
                        <span class="w-6 h-6 rounded-full bg-[#8be836] text-zinc-950 flex items-center justify-center">
                            <i data-lucide="play" class="w-3 h-3 fill-current"></i>
                        </span>
                    </span>
                </span>
                <span class="text-[11px] font-bold whitespace-nowrap">Ver Video</span>
            </button>
        @elseif($resolvedType === 'image')
            <button
                type="button"
                onclick='window.openMediaPreview({!! $payloadJson !!})'
                class="group/img inline-flex items-center gap-2 pr-3 pl-1 py-1 rounded-xl bg-white hover:bg-zinc-100 border border-zinc-200 text-zinc-800 transition-all cursor-pointer"
                title="Ampliar imagen preview"
            >
                <span class="w-10 h-10 rounded-lg overflow-hidden bg-zinc-900 relative flex-shrink-0 block">
                    <img src="{{ $src }}" alt="{{ $title }}" class="w-full h-full object-cover group-hover/img:scale-105 transition-transform">
                    <span class="absolute inset-0 bg-black/45 opacity-0 group-hover/img:opacity-100 transition-opacity flex items-center justify-center text-white">
                        <i data-lucide="maximize-2" class="w-3.5 h-3.5"></i>
                    </span>
                </span>
                <span class="text-[11px] font-bold whitespace-nowrap">Ver Imagen</span>
            </button>
        @else
            {{-- Audio compacto --}}
            <div class="inline-flex items-center gap-2 w-full md:w-auto">
                <button
                    type="button"
                    onclick='window.openMediaPreview({!! $payloadJson !!})'
                    class="w-8 h-8 rounded-full bg-zinc-950 hover:bg-black text-[#8be836] inline-flex items-center justify-center flex-shrink-0 cursor-pointer"
                    title="Reproducir en reproductor flotante"
                >
                    <i data-lucide="play" class="w-3.5 h-3.5 fill-current"></i>
                </button>
                <audio controls preload="metadata" class="h-8 w-full md:w-48" src="{{ $src }}"></audio>
            </div>
        @endif
    @endif
@endif
