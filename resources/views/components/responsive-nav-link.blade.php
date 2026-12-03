@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full px-4 py-2.5 rounded-2xl text-start text-sm font-black text-zinc-950 bg-[#8be836] transition-all'
            : 'block w-full px-4 py-2.5 rounded-2xl text-start text-sm font-bold text-zinc-600 hover:text-zinc-950 hover:bg-zinc-100 transition-all';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
