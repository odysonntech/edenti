<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center px-6 py-3 bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-sm rounded-full transition-all hover:scale-[1.01] focus:outline-none focus:ring-2 focus:ring-[#8be836] focus:ring-offset-2 disabled:opacity-50 cursor-pointer']) }}>
    {{ $slot }}
</button>
