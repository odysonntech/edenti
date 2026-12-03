<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'edenti') }} - Panel de Creador & Ventas</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Scripts & Styles -->
    @include('layouts.partials.theme-script')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#ebeeed] text-zinc-800 antialiased min-h-screen px-3 md:px-6 pb-8" x-data="{ mobileMenuOpen: false }">
    <div class="max-w-[1720px] mx-auto">

        <!-- Topbar Fija del Estudio de Creador -->
        <header class="sticky top-0 z-40 bg-[#ebeeed]/95 backdrop-blur-md py-3.5 mb-5 border-b border-zinc-200/60 transition-all">
            <div class="flex items-center justify-between gap-3 md:gap-4">
                
                <!-- Botón Móvil + Logo & Badge Creador -->
                <div class="flex items-center gap-2.5 md:gap-3">
                    <button
                        type="button"
                        @click="mobileMenuOpen = !mobileMenuOpen"
                        class="lg:hidden inline-flex items-center justify-center w-10 h-10 rounded-full bg-white border border-zinc-200/90 text-zinc-800 hover:border-zinc-400 cursor-pointer"
                        aria-label="{{ __('Abrir menú') }}"
                    >
                        <i data-lucide="menu" class="w-5 h-5" x-show="!mobileMenuOpen"></i>
                        <i data-lucide="x" class="w-5 h-5" x-show="mobileMenuOpen" x-cloak></i>
                    </button>
                    <a href="{{ route('home') }}" class="text-2xl font-black tracking-tight text-zinc-950 flex items-center gap-1.5 hover:opacity-80 transition-opacity">
                        <span>edenti</span>
                    </a>
                    <span class="hidden sm:inline-flex px-3 py-1 rounded-full bg-[#8be836]/30 text-zinc-950 text-xs font-black uppercase tracking-wider border border-[#8be836]/50">
                        {{ __('Estudio de Creador') }}
                    </span>
                </div>

                <!-- Botones y Acciones del Usuario a la Derecha -->
                <div class="flex items-center gap-2.5">
                    <!-- Volver al Marketplace -->
                    <a href="{{ route('home') }}" class="hidden sm:inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white border border-zinc-200/90 text-xs font-bold text-zinc-700 hover:text-zinc-950 transition-all">
                        <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                        <span>{{ __('Volver al Marketplace') }}</span>
                    </a>

                    <!-- Ganancias de Ventas (Separado de créditos) -->
                    <a href="{{ route('creator.sales') }}" class="flex items-center gap-2 bg-zinc-900 text-white border border-zinc-800 rounded-full px-3.5 py-2 text-xs md:text-sm font-semibold hover:border-[#8be836] transition-colors" title="{{ __('Ganancias por Ventas (Creador)') }}">
                        <i data-lucide="coins" class="w-4 h-4 text-[#8be836]"></i>
                        <span class="text-zinc-400 font-normal hidden lg:inline">{{ __('Ganancias:') }}</span>
                        <span class="text-[#8be836] font-bold">${{ number_format(auth()->user()->getWallet()->earnings_balance ?? 0, 2) }}</span>
                    </a>

                    <!-- Créditos para Comprar -->
                    <a href="{{ route('wallet.index') }}" class="flex items-center gap-2 bg-white border border-zinc-200/90 rounded-full px-3.5 py-2 text-xs md:text-sm font-semibold hover:border-[#8be836] transition-colors" title="{{ __('Créditos para Compras en Marketplace') }}">
                        <span class="w-2 h-2 rounded-full bg-[#8be836] animate-pulse"></span>
                        <span class="text-zinc-500 font-normal hidden sm:inline">{{ __('Créditos:') }}</span>
                        <span class="text-zinc-900 font-bold">${{ number_format(auth()->user()->getWallet()->balance, 2) }}</span>
                    </a>

                    <!-- Subir Nuevo Recurso -->
                    <a href="{{ route('products.create') }}" class="inline-flex items-center gap-1.5 bg-[#8be836] hover:bg-[#7bd12e] text-zinc-900 font-black text-xs md:text-sm px-4 py-2.5 rounded-full transition-all">
                        <i data-lucide="plus" class="w-4 h-4 stroke-[2.5]"></i>
                        <span>{{ __('Subir Recurso') }}</span>
                    </a>

                    <!-- Selector de Idioma ES / EN -->
                    <x-language-toggle />

                    <!-- Selector de Tema Claro / Oscuro -->
                    <x-theme-toggle />

                    <!-- Campana de Notificaciones Dinámicas -->
                    @include('layouts.partials.notifications-dropdown')

                    <!-- Píldora de Iconos: Librería & Avatar -->
                    <div class="flex items-center gap-2 bg-white border border-zinc-200/90 rounded-full p-1">
                        <!-- Librería / Compras -->
                        <a href="{{ route('library.index') }}" title="Mi Librería" class="p-2 hover:bg-zinc-100 rounded-full text-zinc-600 transition-colors">
                            <i data-lucide="shopping-bag" class="w-4 h-4 md:w-5 md:h-5"></i>
                        </a>

                        @if(auth()->user()->isAdmin())
                            <!-- Acceso rápido Admin -->
                            <a href="{{ route('admin.index') }}" title="Panel Admin" class="p-2 hover:bg-zinc-100 rounded-full text-amber-600 transition-colors">
                                <i data-lucide="shield" class="w-4 h-4 md:w-5 md:h-5"></i>
                            </a>
                        @endif

                        <!-- Avatar Usuario -->
                        <div class="dropdown dropdown-end">
                            <label tabindex="0" class="btn btn-ghost btn-circle avatar w-8 h-8 md:w-9 md:h-9 cursor-pointer">
                                <img 
                                    src="{{ auth()->user()->avatar_url }}" 
                                    alt="{{ auth()->user()->name }}" 
                                    class="rounded-full object-cover w-full h-full border border-zinc-200"
                                >
                            </label>
                            <ul tabindex="0" class="mt-3 z-50 p-2 menu menu-sm dropdown-content bg-white rounded-2xl w-60 border border-zinc-100">
                                <li class="px-3 py-2 border-b border-zinc-100 mb-1">
                                    <span class="font-bold text-zinc-900 block truncate">{{ auth()->user()->name }}</span>
                                    <span class="text-xs text-zinc-400 block truncate">{{ auth()->user()->email }}</span>
                                </li>
                                <li><a href="{{ route('wallet.index') }}" class="flex items-center gap-2"><i data-lucide="wallet" class="w-4 h-4 text-zinc-500"></i> Mis Créditos (${{ number_format(auth()->user()->getWallet()->balance, 2) }})</a></li>
                                <li><a href="{{ route('library.index') }}" class="flex items-center gap-2"><i data-lucide="package" class="w-4 h-4 text-zinc-500"></i> Mis Compras / Librería</a></li>
                                <li class="border-t border-zinc-100 mt-1">
                                    <a href="{{ route('news.index') }}" class="flex items-center gap-2"><i data-lucide="newspaper" class="w-4 h-4 text-zinc-500"></i> Noticias de edenti</a>
                                </li>
                                <li><a href="{{ auth()->user()->profile_url }}" class="flex items-center gap-2"><i data-lucide="user" class="w-4 h-4 text-zinc-500"></i> Mi Perfil Público</a></li>
                                <li><a href="{{ route('profile.edit') }}" class="flex items-center gap-2"><i data-lucide="settings" class="w-4 h-4 text-zinc-500"></i> Ajustes de Perfil</a></li>
                                <li>
                                    <button type="button" onclick="openBugReportModal()" class="w-full text-left px-3 py-2 text-zinc-700 hover:bg-zinc-50 rounded-lg flex items-center gap-2 cursor-pointer">
                                        <i data-lucide="bug" class="w-4 h-4 text-rose-500"></i>
                                        <span>Reportar un Error</span>
                                    </button>
                                </li>
                                @if(auth()->user()->isAdmin())
                                    <li class="border-t border-zinc-100 mt-1"><a href="{{ route('admin.index') }}" class="text-amber-600 font-semibold flex items-center gap-2"><i data-lucide="shield" class="w-4 h-4 text-amber-600"></i> Panel Administrador</a></li>
                                    <li><a href="{{ route('admin.news.index') }}" class="text-zinc-700 flex items-center gap-2"><i data-lucide="file-text" class="w-4 h-4 text-zinc-500"></i> Administrar Noticias</a></li>
                                    <li><a href="{{ route('admin.libraries.index') }}" class="text-zinc-700 flex items-center gap-2"><i data-lucide="boxes" class="w-4 h-4 text-zinc-500"></i> Moderar Librerías & Ítems</a></li>
                                    {{-- Reclamaciones & Apelaciones (Deshabilitado temporalmente)
                                    <li><a href="{{ route('admin.copyright.index') }}" class="text-red-600 flex items-center gap-2"><i data-lucide="scale" class="w-4 h-4 text-red-600"></i> Reclamaciones & Apelaciones</a></li>
                                    --}}
                                    <li><a href="{{ route('admin.bug-reports.index') }}" class="text-rose-600 flex items-center gap-2"><i data-lucide="bug" class="w-4 h-4 text-rose-600"></i> Reportes de Errores</a></li>
                                    <li><a href="{{ route('admin.verifications.index') }}" class="text-sky-600 flex items-center gap-2"><i data-lucide="badge-check" class="w-4 h-4 text-sky-600"></i> Solicitudes de Verificación</a></li>
                                @endif
                                <li class="border-t border-zinc-100 mt-1 pt-1">
                                    <form method="POST" action="{{ route('logout') }}" class="block w-full p-0">
                                        @csrf
                                        <button type="submit" class="w-full text-left px-3 py-2 text-red-500 hover:bg-red-50 rounded-lg font-semibold flex items-center gap-2 cursor-pointer transition-colors">
                                            <i data-lucide="log-out" class="w-4 h-4 text-red-500"></i>
                                            <span>Cerrar Sesión</span>
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Mensajes Flash -->
        @if(session('status'))
            <div class="mb-4 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-medium text-sm flex items-center justify-between">
                <span>{{ session('status') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:opacity-75 ml-2 inline-flex items-center cursor-pointer" aria-label="Cerrar"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
        @endif

        @if($errors->any())
            <div class="mb-4 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-sm">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Layout Central con Sidebar del Creador -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            
            <!-- Backdrop Móvil -->
            <div
                x-show="mobileMenuOpen"
                x-cloak
                @click="mobileMenuOpen = false"
                class="fixed inset-0 bg-zinc-950/50 backdrop-blur-xs z-40 lg:hidden"
            ></div>

            <!-- Sidebar Creador Fijo y Altura Completa -->
            <aside
                :class="mobileMenuOpen ? 'fixed inset-y-3 left-3 z-50 w-72 flex shadow-2xl' : 'hidden lg:flex'"
                class="lg:col-span-3 lg:sticky lg:top-[88px] lg:h-[calc(100vh-120px)] overflow-y-auto bg-white rounded-[32px] p-6 border border-zinc-200/80 flex-col justify-between custom-scrollbar"
            >
                
                <div>
                    <span class="text-[10px] font-black uppercase tracking-wider text-zinc-400 block px-3 mb-2">{{ __('Herramientas de Creador') }}</span>
                    <nav class="space-y-1.5">
                        <a 
                            href="{{ route('creator.sales') }}" 
                            class="flex items-center gap-3 px-4 py-3 rounded-2xl font-bold text-sm transition-all {{ request()->routeIs('creator.sales') ? 'bg-[#8be836] text-zinc-950 font-black' : 'text-zinc-600 hover:bg-zinc-50' }}"
                        >
                            <i data-lucide="bar-chart-3" class="w-5 h-5 flex-shrink-0"></i>
                            <span>{{ __('Ventas & Rendimiento') }}</span>
                        </a>

                        <a 
                            href="{{ route('creator.withdrawals.index') }}" 
                            class="flex items-center gap-3 px-4 py-3 rounded-2xl font-bold text-sm transition-all {{ request()->routeIs('creator.withdrawals.*') ? 'bg-[#8be836] text-zinc-950 font-black' : 'text-zinc-600 hover:bg-zinc-50' }}"
                        >
                            <i data-lucide="banknote" class="w-5 h-5 flex-shrink-0"></i>
                            <span>{{ __('Retirar Dinero') }}</span>
                        </a>

                        <a 
                            href="{{ route('creator.libraries') }}" 
                            class="flex items-center gap-3 px-4 py-3 rounded-2xl font-bold text-sm transition-all {{ request()->routeIs('creator.libraries') || request()->routeIs('products.my-uploads') || request()->routeIs('products.items.manage') ? 'bg-[#8be836] text-zinc-950 font-black' : 'text-zinc-600 hover:bg-zinc-50' }}"
                        >
                            <i data-lucide="folder-kanban" class="w-5 h-5 flex-shrink-0"></i>
                            <span>{{ __('Mis Librerías e Ítems') }}</span>
                        </a>

                        <a 
                            href="{{ route('products.create') }}" 
                            class="flex items-center gap-3 px-4 py-3 rounded-2xl font-bold text-sm transition-all {{ request()->routeIs('products.create') ? 'bg-[#8be836] text-zinc-950 font-black' : 'text-zinc-600 hover:bg-zinc-50' }}"
                        >
                            <i data-lucide="plus-circle" class="w-5 h-5 flex-shrink-0"></i>
                            <span>{{ __('Publicar Nueva Librería') }}</span>
                        </a>

                        <a 
                            href="{{ route('seller.discounts.index') }}" 
                            class="flex items-center gap-3 px-4 py-3 rounded-2xl font-bold text-sm transition-all {{ request()->routeIs('seller.discounts.*') ? 'bg-[#8be836] text-zinc-950 font-black' : 'text-zinc-600 hover:bg-zinc-50' }}"
                        >
                            <i data-lucide="percent" class="w-5 h-5 flex-shrink-0"></i>
                            <span>{{ __('Mis Descuentos') }}</span>
                        </a>

                        {{-- Reclamaciones & Apelar (Deshabilitado temporalmente)
                        <a 
                            href="{{ route('creator.claims') }}" 
                            class="flex items-center gap-3 px-4 py-3 rounded-2xl font-bold text-sm transition-all {{ request()->routeIs('creator.claims') ? 'bg-[#8be836] text-zinc-950 font-black' : 'text-zinc-600 hover:bg-zinc-50' }}"
                        >
                            <i data-lucide="scale" class="w-5 h-5 flex-shrink-0"></i>
                            <span>Reclamaciones & Apelar</span>
                        </a>
                        --}}
                    </nav>
                </div>

                <div class="border-t border-zinc-100 pt-5 space-y-2 mt-6">
                    <span class="text-[10px] font-black uppercase tracking-wider text-zinc-400 block px-3">{{ __('Comunidad & Plataforma') }}</span>
                    
                    <a href="{{ route('news.index') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-semibold text-zinc-600 hover:bg-zinc-50 transition-colors">
                        <i data-lucide="newspaper" class="w-4 h-4 text-zinc-500"></i>
                        <span>{{ __('Noticias & Novedades') }}</span>
                    </a>

                    <a href="{{ route('wallet.index') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-semibold text-zinc-600 hover:bg-zinc-50 transition-colors">
                        <i data-lucide="wallet" class="w-4 h-4 text-zinc-500"></i>
                        <span>{{ __('Créditos & Recargas') }}</span>
                    </a>

                    <a href="{{ route('home') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-semibold text-zinc-900 bg-zinc-100 hover:bg-zinc-200 transition-colors font-bold mt-2">
                        <i data-lucide="shopping-cart" class="w-4 h-4 text-zinc-900"></i>
                        <span>{{ __('Ir al Marketplace') }}</span>
                    </a>

                    <button type="button" onclick="openBugReportModal()" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-semibold text-zinc-600 hover:text-rose-600 hover:bg-rose-50 transition-colors w-full text-left cursor-pointer">
                        <i data-lucide="bug" class="w-4 h-4 text-rose-500"></i>
                        <span>{{ __('Reportar un Error') }}</span>
                    </button>

                    <form method="POST" action="{{ route('logout') }}" class="pt-1">
                        @csrf
                        <button type="submit" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-semibold text-zinc-700 hover:text-zinc-950 transition-colors w-full text-left hover:bg-zinc-50 cursor-pointer">
                            <i data-lucide="log-out" class="w-4 h-4 text-zinc-500"></i>
                            <span>{{ __('Cerrar Sesión') }}</span>
                        </button>
                    </form>
                </div>

            </aside>

            <!-- Área de Contenido Principal -->
            <main class="lg:col-span-9">
                @yield('content')
            </main>

        </div>

    </div>

    <!-- Configuración Tiempo Real (Apinator) y Firebase Push -->
    @include('layouts.partials.realtime-config')

    <!-- Sistema Global de Previews Multimedia (Audio Flotante + Lightbox Video/Imagen) -->
    @include('layouts.partials.media-preview-player')

    <!-- Modal Global de Reporte de Errores -->
    @include('layouts.partials.report-bug-modal')

    @stack('scripts')
</body>
</html>
