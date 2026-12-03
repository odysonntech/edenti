@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center px-4 py-2 rounded-full bg-[#8be836] text-xs font-black text-zinc-950 transition-all'
            : 'inline-flex items-center px-4 py-2 rounded-full text-xs font-bold text-zinc-600 hover:bg-white hover:text-zinc-950 transition-all';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
