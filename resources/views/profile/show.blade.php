@extends('layouts.edenti')

@section('content')
<div class="max-w-5xl mx-auto space-y-6 pb-12">

    <!-- Mensajes Flash de Estado -->
    @if(session('status'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-medium text-sm flex items-center justify-between">
            <div class="flex items-center gap-2">
                <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600 flex-shrink-0"></i>
                <span>{{ session('status') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="p-1 rounded-lg text-emerald-600 hover:bg-emerald-100 transition-colors ml-2 cursor-pointer" aria-label="Cerrar"><i data-lucide="x" class="w-4 h-4"></i></button>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-sm">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- TARJETA PRINCIPAL DEL PERFIL (Inspirada en las referencias minimalistas & modernas) -->
    <div class="bg-white rounded-3xl border border-zinc-200/80 overflow-hidden">
        
        <!-- Banner / Cover Superior -->
        <div class="h-48 md:h-64 w-full relative overflow-hidden bg-gradient-to-r from-zinc-900 via-zinc-800 to-black">
            @if($user->cover_photo)
                <img 
                    src="{{ $user->cover_url }}" 
                    alt="Portada de {{ $user->name }}" 
                    class="w-full h-full object-cover"
                >
            @else
                <!-- Banner abstracto moderno de respaldo -->
                <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-zinc-800 via-zinc-950 to-black flex items-center justify-center opacity-90">
                    <div class="w-full h-full opacity-10 bg-[radial-gradient(#8be836_1px,transparent_1px)] [background-size:16px_16px]"></div>
                </div>
            @endif

            <!-- Badges flotantes en la esquina superior del Banner -->
            <div class="absolute top-4 right-4 flex items-center gap-2 z-10">
                @if($user->isVerified())
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/95 backdrop-blur-md text-zinc-900 text-xs font-black border border-zinc-200">
                        <x-verified-badge size="w-4 h-4" />
                        <span>Verificado</span>
                    </span>
                @endif

                @if($isOwner)
                    <button 
                        type="button" 
                        onclick="openEditProfileModal()" 
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-black/60 hover:bg-black/80 backdrop-blur-md text-white text-xs font-bold transition-all border border-white/20 cursor-pointer"
                    >
                        <i data-lucide="camera" class="w-3.5 h-3.5"></i>
                        <span>Cambiar Portada</span>
                    </button>
                @endif
            </div>
        </div>

        <!-- Cuerpo del Perfil -->
        <div class="px-6 md:px-10 pb-8 pt-0 relative">
            
            <!-- Fila superior: Avatar y Botones de Acción -->
            <div class="flex flex-col sm:flex-row items-center sm:items-end justify-between gap-4 -mt-16 md:-mt-20 mb-6">
                
                <!-- Avatar Circular Sobrepuesto -->
                <div class="relative group">
                    <div class="w-28 h-28 md:w-36 md:h-36 rounded-full overflow-hidden border-4 border-white bg-zinc-900 relative">
                        <img 
                            src="{{ $user->avatar_url }}" 
                            alt="{{ $user->name }}" 
                            class="w-full h-full object-cover"
                        >
                    </div>
                    @if($isOwner)
                        <button 
                            type="button" 
                            onclick="openEditProfileModal()" 
                            class="absolute inset-0 rounded-full bg-black/40 flex items-center justify-center text-white opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer"
                            title="Cambiar avatar"
                        >
                            <i data-lucide="camera" class="w-6 h-6"></i>
                        </button>
                    @endif
                </div>

                <!-- Botones de Acción: Seguir / Editar Perfil / Solicitar Verificación -->
                <div class="flex flex-wrap items-center justify-center gap-2.5">
                    @if($isOwner)
                        <!-- Editar Perfil -->
                        <button 
                            type="button" 
                            onclick="openEditProfileModal()" 
                            class="px-5 py-2.5 rounded-full bg-zinc-100 hover:bg-zinc-200 text-zinc-900 font-bold text-xs transition-colors flex items-center gap-2 cursor-pointer"
                        >
                            <i data-lucide="edit-3" class="w-4 h-4"></i>
                            <span>Editar Perfil</span>
                        </button>

                        <!-- Botón o Estado de Verificación -->
                        @if($user->isVerified())
                            <div class="px-4 py-2.5 rounded-full bg-sky-50 text-sky-700 border border-sky-200 text-xs font-bold flex items-center gap-2">
                                <x-verified-badge size="w-4 h-4" />
                                <span>Cuenta Verificada</span>
                            </div>
                        @elseif($latestVerification && $latestVerification->status === 'pending')
                            <div class="px-4 py-2.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-xs font-bold flex items-center gap-2" title="Tu solicitud está siendo revisada por los administradores">
                                <i data-lucide="clock" class="w-4 h-4 text-amber-600"></i>
                                <span>Verificación en Revisión</span>
                            </div>
                        @else
                            <button 
                                type="button" 
                                onclick="openVerificationModal()" 
                                class="px-5 py-2.5 rounded-full bg-sky-500 hover:bg-sky-600 text-white font-bold text-xs transition-colors flex items-center gap-2 cursor-pointer"
                            >
                                <i data-lucide="badge-check" class="w-4 h-4"></i>
                                <span>Solicitar Verificación</span>
                            </button>
                        @endif

                    @else
                        {{-- Botón Seguir / Dejar de Seguir Dinámico (Deshabilitado temporalmente)
                        @auth
                            <button 
                                type="button" 
                                id="followButton" 
                                data-user-id="{{ $user->id }}"
                                onclick="toggleFollow(this)" 
                                class="px-7 py-2.5 rounded-full font-black text-xs transition-all flex items-center gap-2 cursor-pointer {{ $isFollowing ? 'bg-zinc-200 hover:bg-zinc-300 text-zinc-800' : 'bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950' }}"
                            >
                                <span id="followButtonIcon" class="inline-flex"><i data-lucide="{{ $isFollowing ? 'user-check' : 'user-plus' }}" class="w-4 h-4"></i></span>
                                <span id="followButtonText">{{ $isFollowing ? 'Siguiendo' : 'Seguir' }}</span>
                            </button>
                        @else
                            <a 
                                href="{{ route('login') }}" 
                                class="px-7 py-2.5 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs transition-all flex items-center gap-2"
                            >
                                <i data-lucide="user-plus" class="w-4 h-4"></i>
                                <span>Seguir</span>
                            </a>
                        @endauth
                        --}}
                    @endif
                </div>

            </div>

            <!-- Información Principal del Usuario -->
            <div class="space-y-3">
                
                <!-- Nombre, Insignia y Handle -->
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-2xl md:text-3xl font-black text-zinc-950 tracking-tight">
                            {{ $user->name }}
                        </h1>
                        @if($user->isVerified())
                            <x-verified-badge size="w-6 h-6" />
                        @endif

                        @if($user->headline)
                            <span class="px-3 py-1 rounded-full bg-zinc-100 text-zinc-700 text-xs font-semibold">
                                {{ $user->headline }}
                            </span>
                        @endif
                    </div>
                    
                    <p class="text-sm font-semibold text-zinc-400 mt-0.5">
                        {{ '@' . ($user->username ?: $user->id) }}
                    </p>
                </div>

                <!-- Biografía -->
                @if($user->bio)
                    <p class="text-sm text-zinc-600 max-w-2xl leading-relaxed whitespace-pre-line font-medium">
                        {{ $user->bio }}
                    </p>
                @elseif($isOwner)
                    <p class="text-xs text-zinc-400 italic">
                        No has añadido una biografía aún. Haz clic en "Editar Perfil" para presentarte ante la comunidad.
                    </p>
                @endif

                <!-- Meta información: Ubicación y Enlaces Sociales -->
                <div class="flex flex-wrap items-center gap-4 pt-1 text-xs text-zinc-500 font-medium">
                    @if($user->location)
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="map-pin" class="w-4 h-4 text-zinc-400"></i>
                            <span>{{ $user->location }}</span>
                        </span>
                    @endif

                    @if($user->website)
                        <a href="{{ $user->website }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-1.5 text-zinc-700 hover:text-black transition-colors font-bold">
                            <i data-lucide="globe" class="w-4 h-4 text-zinc-400"></i>
                            <span>{{ parse_url($user->website, PHP_URL_HOST) ?: $user->website }}</span>
                        </a>
                    @endif

                    @if($user->instagram_handle)
                        <a href="https://instagram.com/{{ $user->instagram_handle }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-1.5 text-pink-600 hover:text-pink-700 transition-colors font-bold">
                            <i data-lucide="instagram" class="w-4 h-4"></i>
                            <span>@ {{ $user->instagram_handle }}</span>
                        </a>
                    @endif

                    @if($user->twitter_handle)
                        <a href="https://x.com/{{ $user->twitter_handle }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-1.5 text-zinc-800 hover:text-black transition-colors font-bold">
                            <i data-lucide="twitter" class="w-4 h-4 text-zinc-700"></i>
                            <span>@ {{ $user->twitter_handle }}</span>
                        </a>
                    @endif

                    <span class="flex items-center gap-1.5 text-zinc-400">
                        <i data-lucide="calendar" class="w-4 h-4"></i>
                        <span>Miembro desde {{ $user->created_at->translatedFormat('F Y') }}</span>
                    </span>
                </div>

                <!-- Métricas & Contadores (Librerías, Ventas) -->
                <div class="pt-5 mt-4 border-t border-zinc-100 flex flex-wrap items-center gap-6 md:gap-10">
                    {{-- Seguidores y Siguiendo (Deshabilitado temporalmente)
                    <!-- Seguidores -->
                    <div class="flex items-baseline gap-1.5">
                        <span id="followersCountText" class="text-xl font-black text-zinc-950">{{ $stats['followers_count'] }}</span>
                        <span class="text-xs font-semibold text-zinc-400">Seguidores</span>
                    </div>

                    <!-- Siguiendo -->
                    <div class="flex items-baseline gap-1.5">
                        <span class="text-xl font-black text-zinc-950">{{ $stats['following_count'] }}</span>
                        <span class="text-xs font-semibold text-zinc-400">Siguiendo</span>
                    </div>
                    --}}

                    <!-- Librerías -->
                    <div class="flex items-baseline gap-1.5">
                        <span class="text-xl font-black text-zinc-950">{{ $stats['libraries_count'] }}</span>
                        <span class="text-xs font-semibold text-zinc-400">Librerías</span>
                    </div>

                    <!-- Ventas Totales -->
                    <div class="flex items-baseline gap-1.5">
                        <span class="text-xl font-black text-[#8be836]">{{ $stats['total_sales'] }}</span>
                        <span class="text-xs font-semibold text-zinc-400">Ventas</span>
                    </div>
                </div>

            </div>

        </div>

    </div>

    <!-- SECCIÓN DE LIBRERÍAS CON SCROLL INFINITO -->
    <div class="space-y-4">
        
        <!-- Encabezado de la Sección -->
        <div class="flex items-center justify-between px-2">
            <div class="flex items-center gap-3">
                <h3 class="text-xl font-black text-zinc-950 tracking-tight flex items-center gap-2">
                    <i data-lucide="package" class="w-5 h-5 text-zinc-700"></i>
                    <span>Librerías Publicadas</span>
                </h3>
                <span class="px-2.5 py-0.5 rounded-full bg-zinc-200 text-zinc-800 text-xs font-black">
                    {{ $products->total() }}
                </span>
            </div>

            @if($isOwner)
                <a href="{{ route('products.create') }}" class="px-4 py-2 rounded-full bg-[#8be836] hover:bg-[#78cd2a] text-zinc-950 font-bold text-xs flex items-center gap-1.5 transition-colors">
                    <i data-lucide="plus" class="w-4 h-4 stroke-[2.5]"></i>
                    <span>Subir Nueva Librería</span>
                </a>
            @endif
        </div>

        <!-- Grid de Tarjetas de Librería -->
        <div id="librariesGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @include('profile.partials.product-cards', ['products' => $products])
        </div>

        <!-- Centinela e Indicador de Carga para Scroll Infinito -->
        <div id="infiniteScrollContainer" class="py-8 text-center" data-next-page="{{ $products->nextPageUrl() }}">
            <!-- Indicador Spinner de Carga -->
            <div id="infiniteScrollSpinner" class="hidden flex-col items-center justify-center gap-2 py-4">
                <div class="w-7 h-7 border-3 border-zinc-300 border-t-[#8be836] rounded-full animate-spin"></div>
                <span class="text-xs font-bold text-zinc-400">Cargando más librerías...</span>
            </div>

            <!-- Mensaje de Fin de Contenido -->
            <div id="infiniteScrollEnd" class="{{ $products->hasMorePages() ? 'hidden' : '' }} py-4 text-xs font-bold text-zinc-400">
                @if($products->total() > 0)
                    <span class="inline-flex items-center gap-1.5"><i data-lucide="check" class="w-3.5 h-3.5"></i><span>Has llegado al final de las librerías de {{ $user->name }}</span></span>
                @endif
            </div>

            <!-- Elemento de disparo para Intersection Observer -->
            <div id="infiniteScrollTrigger" class="h-4 w-full"></div>
        </div>

    </div>

</div>

<!-- ================= MODAL EDITAR PERFIL COMPLETO (Solo Dueño) ================= -->
@if($isOwner)
<div 
    id="editProfileModal" 
    class="fixed inset-0 z-[9999] bg-black/60 backdrop-blur-sm items-center justify-center p-4 overflow-y-auto"
    style="display: none;"
    onclick="if(event.target === this) closeEditProfileModal()"
>
    <div class="bg-white rounded-3xl p-6 md:p-8 max-w-2xl w-full border border-zinc-200 my-8 max-h-[90vh] overflow-y-auto custom-scrollbar relative" onclick="event.stopPropagation()">
        
        <div class="flex items-start justify-between border-b border-zinc-100 pb-4 mb-5">
            <div>
                <h3 class="text-xl font-black text-zinc-950 flex items-center gap-2">
                    <i data-lucide="user-cog" class="w-5 h-5 text-zinc-800"></i>
                    <span>Editar Información de Perfil</span>
                </h3>
                <p class="text-xs text-zinc-500 mt-1">Personaliza cómo te ven los demás usuarios y compradores en edenti.</p>
            </div>
            <button type="button" onclick="closeEditProfileModal()" class="p-1.5 rounded-xl text-zinc-400 hover:text-zinc-700 hover:bg-zinc-100 transition-colors cursor-pointer" aria-label="Cerrar">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('user.profile.update') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <!-- Fotos: Avatar & Portada -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-4 rounded-2xl bg-zinc-50 border border-zinc-200">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1">
                        Foto de Perfil (Avatar)
                    </label>
                    <input 
                        type="file" 
                        name="avatar" 
                        accept="image/png,image/jpeg,image/webp" 
                        class="w-full text-xs text-zinc-600 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-zinc-200 file:text-zinc-800 hover:file:bg-zinc-300 cursor-pointer"
                    >
                    <p class="text-[10px] text-zinc-400 mt-1">JPG, PNG o WEBP. Máx. 3MB.</p>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1">
                        Foto de Portada (Banner)
                    </label>
                    <input 
                        type="file" 
                        name="cover_photo" 
                        accept="image/png,image/jpeg,image/webp" 
                        class="w-full text-xs text-zinc-600 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-zinc-200 file:text-zinc-800 hover:file:bg-zinc-300 cursor-pointer"
                    >
                    <p class="text-[10px] text-zinc-400 mt-1">Recomendado 1200x400px. Máx. 5MB.</p>
                </div>
            </div>

            <!-- Nombre y Username -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1">
                        Nombre para Mostrar *
                    </label>
                    <input 
                        type="text" 
                        name="name" 
                        value="{{ old('name', $user->name) }}" 
                        required 
                        class="w-full px-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all"
                    >
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1">
                        Nombre de Usuario (@username) *
                    </label>
                    <input 
                        type="text" 
                        name="username" 
                        value="{{ old('username', $user->username) }}" 
                        required 
                        class="w-full px-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all"
                    >
                </div>
            </div>

            <!-- Titular / Profesión y Ubicación -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1">
                        Profesión o Titular Creativo
                    </label>
                    <input 
                        type="text" 
                        name="headline" 
                        placeholder="Ej: Motion Designer, Productor Musical..." 
                        value="{{ old('headline', $user->headline) }}" 
                        class="w-full px-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all"
                    >
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1">
                        Ubicación / Ciudad
                    </label>
                    <input 
                        type="text" 
                        name="location" 
                        placeholder="Ej: Los Angeles, California" 
                        value="{{ old('location', $user->location) }}" 
                        class="w-full px-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all"
                    >
                </div>
            </div>

            <!-- Biografía -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1">
                    Biografía / Descripción
                </label>
                <textarea 
                    name="bio" 
                    rows="3" 
                    placeholder="Cuéntale a la comunidad sobre tus proyectos, especialidad o trayectoria..." 
                    class="w-full px-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all"
                >{{ old('bio', $user->bio) }}</textarea>
            </div>

            <!-- Redes Sociales y Sitio Web -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1">
                        Sitio Web / Portafolio
                    </label>
                    <input 
                        type="url" 
                        name="website" 
                        placeholder="https://tudominio.com" 
                        value="{{ old('website', $user->website) }}" 
                        class="w-full px-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all"
                    >
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1">
                        Instagram
                    </label>
                    <input 
                        type="text" 
                        name="instagram_handle" 
                        placeholder="ej: usuario_art" 
                        value="{{ old('instagram_handle', $user->instagram_handle) }}" 
                        class="w-full px-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all"
                    >
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1">
                        Twitter / X
                    </label>
                    <input 
                        type="text" 
                        name="twitter_handle" 
                        placeholder="ej: usuario_x" 
                        value="{{ old('twitter_handle', $user->twitter_handle) }}" 
                        class="w-full px-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all"
                    >
                </div>
            </div>

            <!-- Botones de Acción -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-zinc-100">
                <button 
                    type="button" 
                    onclick="closeEditProfileModal()" 
                    class="px-4 py-2.5 text-xs font-bold text-zinc-600 hover:bg-zinc-100 rounded-xl transition-all cursor-pointer"
                >
                    Cancelar
                </button>
                <button 
                    type="submit" 
                    class="px-5 py-2.5 text-xs font-black text-black bg-[#8be836] hover:bg-[#78cd2a] rounded-xl transition-all cursor-pointer"
                >
                    Guardar Cambios
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ================= MODAL SOLICITUD DE VERIFICACIÓN (Estilo YouTube, Meta & X) ================= -->
<div 
    id="verificationModal" 
    class="fixed inset-0 z-[9999] bg-black/60 backdrop-blur-sm items-center justify-center p-4 overflow-y-auto"
    style="display: none;"
    onclick="if(event.target === this) closeVerificationModal()"
>
    <div class="bg-white rounded-3xl p-6 md:p-8 max-w-2xl w-full border border-zinc-200 my-8 max-h-[90vh] overflow-y-auto custom-scrollbar relative" onclick="event.stopPropagation()">
        
        <div class="flex items-start justify-between border-b border-zinc-100 pb-4 mb-5">
            <div>
                <h3 class="text-xl font-black text-zinc-950 flex items-center gap-2">
                    <x-verified-badge size="w-5 h-5" />
                    <span>Solicitar Insignia de Verificación Oficial</span>
                </h3>
                <p class="text-xs text-zinc-500 mt-1">
                    Como en YouTube, Meta y X, la verificación certifica la autenticidad de creadores, productores y marcas destacadas en edenti.
                </p>
            </div>
            <button type="button" onclick="closeVerificationModal()" class="p-1.5 rounded-xl text-zinc-400 hover:text-zinc-700 hover:bg-zinc-100 transition-colors cursor-pointer" aria-label="Cerrar">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('user.verification.request') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <!-- Requisitos Previos -->
            <div class="p-4 rounded-2xl bg-sky-50 border border-sky-200 text-sky-900 text-xs space-y-1.5">
                <p class="font-bold flex items-center gap-1.5">
                    <i data-lucide="shield-check" class="w-4 h-4 text-sky-600"></i>
                    <span>Criterios de Verificación en edenti:</span>
                </p>
                <ul class="list-disc list-inside space-y-0.5 text-sky-800">
                    <li><strong>Autenticidad:</strong> Tu cuenta debe representar a una persona real, creador de contenido o marca registrada.</li>
                    <li><strong>Librerías Activas:</strong> Publicación recurrente de recursos propios respetando derechos de autor.</li>
                    <li><strong>Evidencia:</strong> Debes adjuntar un documento o comprobante de identidad oficial.</li>
                </ul>
            </div>

            <!-- Nombre Completo o Razón Social -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1">
                    Nombre Legal Completo o Marca Comercial *
                </label>
                <input 
                    type="text" 
                    name="full_name" 
                    required 
                    placeholder="Ej: John Doe o Estudio Creativo S.A." 
                    class="w-full px-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all"
                >
            </div>

            <!-- Categoría del Creador -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1">
                    Categoría de tu Cuenta *
                </label>
                <select name="category" required class="w-full px-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all">
                    <option value="music_producer">Productor Musical / Diseñador Sonoro</option>
                    <option value="designer">Diseñador Gráfico / Artista 3D / Ilustrador</option>
                    <option value="content_creator" selected>Creador de Contenido Digital / Video</option>
                    <option value="company_brand">Empresa / Sello Discográfico / Estudio / Marca</option>
                    <option value="developer">Desarrollador / Creador de Software</option>
                    <option value="education">Educador / Academia Creativa</option>
                    <option value="other">Otra Categoría Destacada</option>
                </select>
            </div>

            <!-- Documento de Identidad Oficial -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1">
                    Documento de Identidad / Registro Comercial *
                </label>
                <input 
                    type="file" 
                    name="document" 
                    required 
                    accept="image/png,image/jpeg,image/webp,application/pdf" 
                    class="w-full text-xs text-zinc-600 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-zinc-200 file:text-zinc-800 hover:file:bg-zinc-300 cursor-pointer"
                >
                <p class="text-[10px] text-zinc-400 mt-1">DNI, Pasaporte, Licencia de conducir o Registro de Marca. Formato JPG, PNG o PDF. Máx. 6MB. (Solo visible para los administradores).</p>
            </div>

            <!-- Enlaces Oficiales / Redes -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1">
                    Enlaces a Redes Oficiales / Sitio Web / Spotify / Artstation
                </label>
                <textarea 
                    name="website_or_social_links" 
                    rows="2" 
                    placeholder="https://instagram.com/tu_cuenta&#10;https://open.spotify.com/artist/...&#10;https://artstation.com/..." 
                    class="w-full px-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all"
                ></textarea>
            </div>

            <!-- Justificación / Motivo -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1">
                    ¿Por qué tu cuenta debe ser verificada en edenti? *
                </label>
                <textarea 
                    name="reason" 
                    rows="3" 
                    required 
                    placeholder="Explica brevemente tu trayectoria, comunidad, y por qué es importante proteger la identidad de tu cuenta contra suplantación..." 
                    class="w-full px-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all"
                ></textarea>
            </div>

            <!-- Botones -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-zinc-100">
                <button 
                    type="button" 
                    onclick="closeVerificationModal()" 
                    class="px-4 py-2.5 text-xs font-bold text-zinc-600 hover:bg-zinc-100 rounded-xl transition-all cursor-pointer"
                >
                    Cancelar
                </button>
                <button 
                    type="submit" 
                    class="px-5 py-2.5 text-xs font-bold text-white bg-sky-500 hover:bg-sky-600 rounded-xl transition-all flex items-center gap-1.5 cursor-pointer"
                >
                    <i data-lucide="send" class="w-4 h-4"></i>
                    <span>Enviar Solicitud a Moderación</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endif

@push('scripts')
<script>
// Toggle de Modales
function openEditProfileModal() {
    const modal = document.getElementById('editProfileModal');
    if (modal) modal.style.display = 'flex';
}
function closeEditProfileModal() {
    const modal = document.getElementById('editProfileModal');
    if (modal) modal.style.display = 'none';
}
function openVerificationModal() {
    const modal = document.getElementById('verificationModal');
    if (modal) modal.style.display = 'flex';
}
function closeVerificationModal() {
    const modal = document.getElementById('verificationModal');
    if (modal) modal.style.display = 'none';
}

/* Sistema Dinámico de Seguir / Dejar de Seguir (Deshabilitado temporalmente)
function toggleFollow(btn) {
    const userId = btn.getAttribute('data-user-id');
    const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    btn.disabled = true;

    fetch(`/user/${userId}/follow`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': token,
            'Accept': 'application/json'
        }
    })
    .then(res => res.json())
    .then(data => {
        btn.disabled = false;
        if (data.success) {
            const btnText = document.getElementById('followButtonText');
            const btnIcon = document.getElementById('followButtonIcon');
            const followersCounter = document.getElementById('followersCountText');

            if (data.following) {
                btn.className = 'px-7 py-2.5 rounded-full font-black text-xs transition-all flex items-center gap-2 cursor-pointer bg-zinc-200 hover:bg-zinc-300 text-zinc-800';
                btnText.textContent = 'Siguiendo';
                if (btnIcon) btnIcon.innerHTML = '<i data-lucide="user-check" class="w-4 h-4"></i>';
            } else {
                btn.className = 'px-7 py-2.5 rounded-full font-black text-xs transition-all flex items-center gap-2 cursor-pointer bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950';
                btnText.textContent = 'Seguir';
                if (btnIcon) btnIcon.innerHTML = '<i data-lucide="user-plus" class="w-4 h-4"></i>';
            }

            if (followersCounter && typeof data.followers_count !== 'undefined') {
                followersCounter.textContent = data.followers_count;
            }

            if (window.createIcons) {
                window.createIcons();
            } else if (window.lucide && window.lucide.createIcons) {
                window.lucide.createIcons();
            }
        }
    })
    .catch(err => {
        btn.disabled = false;
        console.error('Error al seguir usuario:', err);
    });
}
*/

// SCROLL INFINITO DE LIBRERÍAS (Intersection Observer)
(function initInfiniteScroll() {
    const trigger = document.getElementById('infiniteScrollTrigger');
    const container = document.getElementById('infiniteScrollContainer');
    const grid = document.getElementById('librariesGrid');
    const spinner = document.getElementById('infiniteScrollSpinner');
    const endMsg = document.getElementById('infiniteScrollEnd');

    if (!trigger || !container || !grid) return;

    let nextPageUrl = container.getAttribute('data-next-page');
    let isLoading = false;

    if (!nextPageUrl) {
        return;
    }

    const loadMore = () => {
        if (!nextPageUrl || isLoading) return;

        isLoading = true;
        if (spinner) spinner.classList.remove('hidden');

        fetch(nextPageUrl, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-Infinite-Scroll': '1'
            }
        })
        .then(res => res.json())
        .then(data => {
            isLoading = false;
            if (spinner) spinner.classList.add('hidden');

            if (data.html) {
                const tempDiv = document.createElement('div');
                tempDiv.innerHTML = data.html;

                while (tempDiv.firstChild) {
                    grid.appendChild(tempDiv.firstChild);
                }

                if (window.lucide && window.lucide.createIcons) {
                    window.lucide.createIcons();
                }
            }

            nextPageUrl = data.next_page_url;
            container.setAttribute('data-next-page', nextPageUrl || '');

            if (!data.has_more) {
                if (endMsg) endMsg.classList.remove('hidden');
                observer.disconnect();
            }
        })
        .catch(err => {
            isLoading = false;
            if (spinner) spinner.classList.add('hidden');
            console.error('Error en scroll infinito:', err);
        });
    };

    const observer = new IntersectionObserver((entries) => {
        if (entries[0].isIntersecting) {
            loadMore();
        }
    }, { rootMargin: '200px' });

    observer.observe(trigger);
})();
</script>
@endpush
@endsection
