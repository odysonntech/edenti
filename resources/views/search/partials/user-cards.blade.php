@forelse($users as $creator)
    <div class="user-card bg-white rounded-3xl border border-zinc-200/80 overflow-hidden flex flex-col justify-between hover:border-zinc-300 transition-all group">
        
        <!-- Banner Mini Superior -->
        <div class="h-20 w-full relative bg-gradient-to-r from-zinc-900 to-black overflow-hidden">
            @if($creator->cover_photo)
                <img src="{{ $creator->cover_url }}" alt="Cover" class="w-full h-full object-cover opacity-80">
            @else
                <div class="absolute inset-0 bg-[radial-gradient(#8be836_1px,transparent_1px)] [background-size:12px_12px] opacity-20"></div>
            @endif

            @if($creator->isVerified())
                <span class="absolute top-2.5 right-2.5 px-2 py-0.5 rounded-full bg-white/90 backdrop-blur-md text-[10px] font-bold text-zinc-900 flex items-center gap-1 border border-zinc-200">
                    <x-verified-badge size="w-3.5 h-3.5" />
                    <span>Verificado</span>
                </span>
            @endif
        </div>

        <!-- Cuerpo de Tarjeta -->
        <div class="px-5 pb-5 pt-0 relative flex-1 flex flex-col justify-between">
            <div>
                <!-- Avatar Flotante -->
                <div class="-mt-9 mb-3">
                    <a href="{{ $creator->profile_url }}" class="inline-block">
                        <img 
                            src="{{ $creator->avatar_url }}" 
                            alt="{{ $creator->name }}" 
                            class="w-16 h-16 rounded-full object-cover border-3 border-white bg-zinc-950 group-hover:scale-105 transition-transform"
                        >
                    </a>
                </div>

                <!-- Nombre y Username -->
                <a href="{{ $creator->profile_url }}" class="block">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <h4 class="text-sm font-black text-zinc-950 group-hover:underline">
                            {{ $creator->name }}
                        </h4>
                        @if($creator->isVerified())
                            <x-verified-badge size="w-3.5 h-3.5" />
                        @endif
                    </div>
                </a>
                <p class="text-xs text-zinc-400 font-medium mt-0.5">
                    {{ '@' . ($creator->username ?: $creator->id) }}
                </p>

                @if($creator->headline)
                    <p class="text-xs text-zinc-600 font-semibold mt-1.5 line-clamp-1">
                        {{ $creator->headline }}
                    </p>
                @endif

                @if($creator->bio)
                    <p class="text-[11px] text-zinc-500 mt-2 line-clamp-2 leading-relaxed">
                        {{ $creator->bio }}
                    </p>
                @endif
            </div>

            <!-- Métricas y Botón -->
            <div class="mt-4 pt-3 border-t border-zinc-100 flex items-center justify-between">
                <div class="flex items-center gap-3 text-xs">
                    <div>
                        <span class="font-black text-zinc-900">{{ $creator->products_count ?? $creator->products()->count() }}</span>
                        <span class="text-zinc-400 text-[10px] block">Librerías</span>
                    </div>
                    {{-- Seguidores (Deshabilitado temporalmente)
                    <div class="w-px h-5 bg-zinc-200"></div>
                    <div>
                        <span class="font-black text-zinc-900">{{ $creator->followers_count ?? $creator->followers()->count() }}</span>
                        <span class="text-zinc-400 text-[10px] block">Seguidores</span>
                    </div>
                    --}}
                </div>

                <a 
                    href="{{ $creator->profile_url }}" 
                    class="px-4 py-1.5 rounded-full bg-zinc-900 hover:bg-black text-white text-xs font-bold transition-all"
                >
                    Ver Perfil
                </a>
            </div>

        </div>

    </div>
@empty
    <div class="col-span-full py-12 text-center bg-white rounded-3xl border border-zinc-200/80 p-6">
        <i data-lucide="users" class="w-10 h-10 text-zinc-300 mx-auto mb-2"></i>
        <h4 class="text-sm font-bold text-zinc-700">No se encontraron creadores</h4>
        <p class="text-xs text-zinc-400 mt-1">Intenta buscar por nombre de usuario, especialidad o biografía.</p>
    </div>
@endforelse
