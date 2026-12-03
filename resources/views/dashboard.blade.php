<x-app-layout>
    <x-slot name="header">
        <h2 class="text-2xl font-black text-zinc-950 tracking-tight">
            Panel Principal
        </h2>
        <p class="text-xs text-zinc-500 mt-1">Bienvenido de nuevo a edenti.</p>
    </x-slot>

    <div class="bg-white rounded-[32px] border border-zinc-200/80 p-8 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h3 class="text-lg font-black text-zinc-950">¡Sesión iniciada correctamente!</h3>
            <p class="text-xs text-zinc-500 mt-1">Explora el marketplace, descarga tus librerías o administra tus ventas en el Estudio de Creador.</p>
        </div>
        <a href="{{ route('home') }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs transition-all whitespace-nowrap">
            Ir al Marketplace →
        </a>
    </div>
</x-app-layout>
