<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center px-5 py-2.5 bg-white border border-zinc-200/90 hover:border-zinc-400 rounded-full font-bold text-xs text-zinc-800 hover:text-zinc-950 focus:outline-none focus:ring-2 focus:ring-[#8be836] focus:ring-offset-2 disabled:opacity-50 transition-all cursor-pointer']) }}>
    {{ $slot }}
</button>
