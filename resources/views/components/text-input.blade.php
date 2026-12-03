@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'w-full bg-zinc-50/90 border border-zinc-300 rounded-2xl py-3 px-4 text-sm font-semibold text-zinc-900 focus:outline-none focus:ring-2 focus:ring-[#8be836] focus:border-transparent focus:bg-white transition-all placeholder:text-zinc-400']) }}>
