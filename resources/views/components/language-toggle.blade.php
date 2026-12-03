@props(['compact' => false])

@php
    $currentLocale = app()->getLocale();
@endphp

<div
    {{ $attributes->merge([
        'class' => 'inline-flex items-center gap-0.5 rounded-full bg-white border border-zinc-200/90 p-0.5 flex-shrink-0'
    ]) }}
    role="group"
    aria-label="{{ __('Seleccionar idioma') }}"
>
    <a
        href="{{ route('locale.switch', 'es') }}"
        class="{{ $compact ? 'px-2 py-1 text-[10px]' : 'px-2.5 py-1.5 text-[11px]' }} rounded-full font-black uppercase tracking-wider transition-all {{ $currentLocale === 'es' ? 'bg-[#8be836] text-zinc-950' : 'text-zinc-500 hover:text-zinc-950' }}"
        title="Español"
        aria-current="{{ $currentLocale === 'es' ? 'true' : 'false' }}"
    >
        ES
    </a>
    <a
        href="{{ route('locale.switch', 'en') }}"
        class="{{ $compact ? 'px-2 py-1 text-[10px]' : 'px-2.5 py-1.5 text-[11px]' }} rounded-full font-black uppercase tracking-wider transition-all {{ $currentLocale === 'en' ? 'bg-[#8be836] text-zinc-950' : 'text-zinc-500 hover:text-zinc-950' }}"
        title="English"
        aria-current="{{ $currentLocale === 'en' ? 'true' : 'false' }}"
    >
        EN
    </a>
</div>
