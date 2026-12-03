@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-bold text-xs text-zinc-700 uppercase tracking-wider mb-1.5']) }}>
    {{ $value ?? $slot }}
</label>
