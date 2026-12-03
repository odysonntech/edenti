@props([
    'spaceBetween' => 8,
])

<div
    {{ $attributes->merge(['class' => 'edenti-pill-swiper relative flex items-center gap-1.5 min-w-0 max-w-full']) }}
    data-pill-swiper
    data-space-between="{{ (int) $spaceBetween }}"
>
    <button
        type="button"
        data-swiper-prev
        class="hidden flex-shrink-0 w-7 h-7 rounded-full bg-zinc-100 hover:bg-zinc-200 border border-zinc-200/80 text-zinc-700 items-center justify-center transition-all cursor-pointer"
        aria-label="Desplazar a la izquierda"
    >
        <i data-lucide="chevron-left" class="w-4 h-4"></i>
    </button>

    <div class="swiper flex-1 min-w-0">
        <div class="swiper-wrapper items-center">
            {{ $slot }}
        </div>
    </div>

    <button
        type="button"
        data-swiper-next
        class="hidden flex-shrink-0 w-7 h-7 rounded-full bg-zinc-100 hover:bg-zinc-200 border border-zinc-200/80 text-zinc-700 items-center justify-center transition-all cursor-pointer"
        aria-label="Desplazar a la derecha"
    >
        <i data-lucide="chevron-right" class="w-4 h-4"></i>
    </button>
</div>
