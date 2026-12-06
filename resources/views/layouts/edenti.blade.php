<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'edenti') }} - Creative Digital Marketplace</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Scripts & Styles -->
    @include('layouts.partials.theme-script')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#ebeeed] text-zinc-800 antialiased min-h-screen px-3 md:px-6 pb-6" x-data="{ mobileMenuOpen: false }">
    <div class="max-w-[1720px] mx-auto">

        <!-- Topbar Superior Fija (Sticky Topbar con Buscador Centrado) -->
        <header class="sticky top-0 z-40 bg-[#ebeeed]/95 backdrop-blur-md py-3.5 mb-5 border-b border-zinc-200/60 transition-all">
            <div class="flex items-center justify-between gap-3 md:gap-4">
                
                <!-- Botón Menú Móvil + Logo Edenti Izquierdo -->
                <div class="flex items-center gap-2.5 md:w-56 flex-shrink-0">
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
                </div>

                <!-- Buscador Centrado en la barra superior -->
                <div class="flex-1 max-w-2xl mx-auto">
                    <form action="{{ route('search.index') }}" method="GET">
                        <div class="relative w-full">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none text-zinc-400">
                                <i data-lucide="search" class="w-5 h-5"></i>
                            </span>
                            <input 
                                type="search" 
                                name="q" 
                                value="{{ request('q') }}"
                                placeholder="{{ __('Buscar librerías, samples, ítems o creadores...') }}" 
                                class="w-full bg-white border border-zinc-200/90 rounded-full py-2.5 pl-11 pr-5 text-sm md:text-base focus:outline-none focus:ring-2 focus:ring-[#8be836] focus:border-transparent transition-all placeholder:text-zinc-400"
                            >
                        </div>
                    </form>
                </div>

                <!-- Acciones de Usuario a la Derecha (Fijas) -->
                <div class="flex items-center justify-end gap-2 md:gap-2.5 flex-shrink-0">
                    <!-- Selector de Idioma ES / EN -->
                    <x-language-toggle />

                    <!-- Selector de Tema Claro / Oscuro -->
                    <x-theme-toggle />

                    @auth
                        <!-- Botón de Créditos / Saldo -->
                        <a href="{{ route('wallet.index') }}" class="flex items-center gap-2 bg-white border border-zinc-200/90 rounded-full px-3.5 py-2 text-xs md:text-sm font-semibold hover:border-[#8be836] transition-colors">
                            <span class="w-2 h-2 rounded-full bg-[#8be836] animate-pulse"></span>
                            <span class="text-zinc-500 font-normal hidden sm:inline">{{ __('Créditos:') }}</span>
                            <span class="text-zinc-900 font-bold">${{ number_format(auth()->user()->getWallet()->balance, 2) }}</span>
                        </a>

                        <!-- Acceso a Panel de Creador -->
                        <a href="{{ route('creator.sales') }}" class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-white border border-zinc-200/90 text-xs font-bold text-zinc-800 hover:text-zinc-950 hover:border-zinc-400 transition-all">
                            <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                            <span>{{ __('Estudio Creador') }}</span>
                        </a>

                        <!-- Subir Recurso / Vender -->
                        <a href="{{ route('products.create') }}" class="hidden md:inline-flex items-center gap-1.5 bg-[#8be836] hover:bg-[#7bd12e] text-zinc-900 font-black text-xs md:text-sm px-4 py-2.5 rounded-full transition-all">
                            <i data-lucide="plus" class="w-4 h-4 stroke-[2.5]"></i>
                            <span>{{ __('Vender') }}</span>
                        </a>

                        <!-- Campana de Notificaciones Dinámicas (al lado izquierdo del icono de usuario) -->
                        @include('layouts.partials.notifications-dropdown')

                        <!-- Píldora de Iconos: Librería & Avatar -->
                        <div class="flex items-center gap-2 bg-white border border-zinc-200/90 rounded-full p-1 ">
                            <!-- Librería / Compras -->
                            <a href="{{ route('library.index') }}" title="{{ __('Mi Librería') }}" class="p-2 hover:bg-zinc-100 rounded-full text-zinc-600 transition-colors">
                                <i data-lucide="shopping-bag" class="w-4 h-4 md:w-5 md:h-5"></i>
                            </a>

                            @if(auth()->user()->isAdmin())
                                <!-- Acceso rápido Admin -->
                                <a href="{{ route('admin.index') }}" title="{{ __('Panel Admin') }}" class="p-2 hover:bg-zinc-100 rounded-full text-amber-600 transition-colors">
                                    <i data-lucide="shield-check" class="w-4 h-4 md:w-5 md:h-5"></i>
                                </a>
                            @endif

                            <!-- Avatar & Nombre -->
                            <div class="dropdown dropdown-end">
                                <label tabindex="0" class="btn btn-ghost btn-circle avatar w-8 h-8 md:w-9 md:h-9 cursor-pointer">
                                    <img 
                                        src="{{ auth()->user()->avatar_url }}" 
                                        alt="{{ auth()->user()->name }}" 
                                        class="rounded-full object-cover w-full h-full border border-zinc-200"
                                    >
                                </label>
                                <ul tabindex="0" class="mt-3 z-50 p-2 menu menu-sm dropdown-content bg-white rounded-2xl w-64 border border-zinc-100">
                                    <li class="px-3 py-2 border-b border-zinc-100 mb-1">
                                        <span class="font-bold text-zinc-900 block truncate">{{ auth()->user()->name }}</span>
                                        <span class="text-xs text-zinc-400 block truncate">{{ auth()->user()->email }}</span>
                                    </li>
                                    <li><a href="{{ route('wallet.index') }}" class="flex items-center gap-2"><i data-lucide="wallet" class="w-4 h-4 text-zinc-500"></i> {{ __('Mis Créditos') }} (${{ number_format(auth()->user()->getWallet()->balance, 2) }})</a></li>
                                    <li><a href="{{ route('library.index') }}" class="flex items-center gap-2"><i data-lucide="package" class="w-4 h-4 text-zinc-500"></i> {{ __('Mis Compras / Librería') }}</a></li>
                                    <li class="border-t border-zinc-100 mt-1">
                                        <a href="{{ route('news.index') }}" class="flex items-center gap-2"><i data-lucide="newspaper" class="w-4 h-4 text-zinc-500"></i> {{ __('Noticias de edenti') }}</a>
                                    </li>
                                    <li><a href="{{ auth()->user()->profile_url }}" class="flex items-center gap-2"><i data-lucide="user" class="w-4 h-4 text-zinc-500"></i> {{ __('Mi Perfil Público') }}</a></li>
                                    <li><a href="{{ route('profile.edit') }}" class="flex items-center gap-2"><i data-lucide="settings" class="w-4 h-4 text-zinc-500"></i> {{ __('Ajustes de Perfil') }}</a></li>
                                    <li>
                                        <button type="button" onclick="openBugReportModal()" class="w-full text-left px-3 py-2 text-zinc-700 hover:bg-zinc-50 rounded-lg flex items-center gap-2 cursor-pointer">
                                            <i data-lucide="bug" class="w-4 h-4 text-rose-500"></i>
                                            <span>{{ __('Reportar un Error') }}</span>
                                        </button>
                                    </li>
                                    @if(auth()->user()->isAdmin())
                                        <li class="border-t border-zinc-100 mt-1"><a href="{{ route('admin.index') }}" class="text-amber-600 font-semibold flex items-center gap-2"><i data-lucide="shield" class="w-4 h-4 text-amber-600"></i> {{ __('Panel Administrador') }}</a></li>
                                        <li><a href="{{ route('admin.news.index') }}" class="text-zinc-700 flex items-center gap-2"><i data-lucide="file-text" class="w-4 h-4 text-zinc-500"></i> {{ __('Administrar Noticias') }}</a></li>
                                        <li><a href="{{ route('admin.libraries.index') }}" class="text-zinc-700 flex items-center gap-2"><i data-lucide="boxes" class="w-4 h-4 text-zinc-500"></i> {{ __('Moderar Librerías & Ítems') }}</a></li>
                                        {{-- Reclamaciones & Apelaciones (Deshabilitado temporalmente)
                                        <li><a href="{{ route('admin.copyright.index') }}" class="text-red-600 flex items-center gap-2"><i data-lucide="scale" class="w-4 h-4 text-red-600"></i> Reclamaciones & Apelaciones</a></li>
                                        --}}
                                        <li><a href="{{ route('admin.bug-reports.index') }}" class="text-rose-600 flex items-center gap-2"><i data-lucide="bug" class="w-4 h-4 text-rose-600"></i> {{ __('Reportes de Errores') }}</a></li>
                                        <li><a href="{{ route('admin.verifications.index') }}" class="text-sky-600 flex items-center gap-2"><i data-lucide="badge-check" class="w-4 h-4 text-sky-600"></i> {{ __('Solicitudes de Verificación') }}</a></li>
                                    @endif
                                    <li class="border-t border-zinc-100 mt-1 pt-1">
                                        <form method="POST" action="{{ route('logout') }}" class="block w-full p-0">
                                            @csrf
                                            <button type="submit" class="w-full text-left px-3 py-2 text-red-500 hover:bg-red-50 rounded-lg font-semibold flex items-center gap-2 cursor-pointer transition-colors">
                                                <i data-lucide="log-out" class="w-4 h-4 text-red-500"></i>
                                                <span>{{ __('Cerrar Sesión') }}</span>
                                            </button>
                                        </form>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    @else
                        <div class="flex items-center gap-2">
                            <a href="{{ route('login') }}" class="px-4 md:px-5 py-2 md:py-2.5 rounded-full bg-white border border-zinc-200/90 text-xs md:text-sm font-bold text-zinc-800 hover:border-zinc-400 transition-all ">
                                {{ __('Iniciar Sesión') }}
                            </a>
                            <a href="{{ route('register') }}" class="px-4 md:px-5 py-2 md:py-2.5 rounded-full bg-[#8be836] text-xs md:text-sm font-bold text-zinc-900 hover:bg-[#7bd12e] transition-all ">
                                {{ __('Registrarse') }}
                            </a>
                        </div>
                    @endauth
                </div>
            </div>
        </header>

        <!-- Mensajes de Notificación Flash -->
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

        <!-- Layout de Tres Columnas con Sidebar Izquierdo Fijo (Sticky) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

            <!-- Backdrop Móvil -->
            <div
                x-show="mobileMenuOpen"
                x-cloak
                @click="mobileMenuOpen = false"
                class="fixed inset-0 bg-zinc-950/50 backdrop-blur-xs z-40 lg:hidden"
            ></div>

            <!-- Sidebar Izquierdo FIJO (Drawer en móvil, Sticky en escritorio) -->
            <aside
                :class="mobileMenuOpen ? 'fixed inset-y-3 left-3 z-50 w-72 flex shadow-2xl' : 'hidden lg:flex'"
                class="lg:col-span-2 lg:sticky lg:top-[88px] lg:h-[calc(100vh-112px)] overflow-y-auto bg-white rounded-3xl p-5 border border-zinc-200/80 flex-col justify-between custom-scrollbar"
            >
                <div>
                    <!-- Marca edenti -->
                    <div class="flex items-center justify-between mb-6 px-2">
                        <a href="{{ route('home') }}" class="flex items-center gap-2">
                            <span class="text-2xl font-black tracking-tight text-zinc-900">edenti</span>
                        </a>
                        <button type="button" @click="mobileMenuOpen = false" class="lg:hidden p-1.5 rounded-full hover:bg-zinc-100 text-zinc-500 cursor-pointer">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>

                    <!-- Navegación "Main" -->
                    <div class="mb-6">
                        <div class="text-xs font-bold text-zinc-900 mb-3 px-3">{{ __('Main') }}</div>
                        <nav class="space-y-1.5">
                            <a href="{{ route('home') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-2xl font-bold text-sm transition-all {{ request()->routeIs('home') && !request('category') && !request('sort') ? 'bg-[#8be836] text-zinc-950 font-black' : 'text-zinc-600 hover:bg-zinc-100' }}">
                                <i data-lucide="home" class="w-5 h-5"></i>
                                <span>{{ __('Home') }}</span>
                            </a>
                            <a href="{{ route('marketplace.trends') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-2xl font-semibold text-sm transition-all {{ request()->routeIs('marketplace.trends') || request('sort') === 'trends' ? 'bg-[#8be836] text-zinc-950 font-black' : 'text-zinc-600 hover:bg-zinc-100' }}">
                                <i data-lucide="flame" class="w-5 h-5"></i>
                                <span>{{ __('Trends') }}</span>
                            </a>
                            @auth
                                {{-- Seguir usuarios (Deshabilitado temporalmente)
                                <a href="{{ route('marketplace.following') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-2xl font-semibold text-sm transition-all {{ request()->routeIs('marketplace.following') ? 'bg-[#8be836] text-zinc-950 font-black' : 'text-zinc-600 hover:bg-zinc-100' }}">
                                    <i data-lucide="users" class="w-5 h-5"></i>
                                    <span>{{ __('Siguiendo') }}</span>
                                </a>
                                --}}
                                <a href="{{ route('saved.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-2xl font-semibold text-sm transition-all {{ request()->routeIs('saved.*') ? 'bg-[#8be836] text-zinc-950 font-black' : 'text-zinc-600 hover:bg-zinc-100' }}">
                                    <i data-lucide="bookmark" class="w-5 h-5"></i>
                                    <span>{{ __('Guardados') }}</span>
                                </a>
                            @endauth
                            <a href="{{ route('news.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-2xl font-semibold text-sm transition-all {{ request()->routeIs('news.*') ? 'bg-[#8be836] text-zinc-950 font-black' : 'text-zinc-600 hover:bg-zinc-100' }}">
                                <i data-lucide="newspaper" class="w-5 h-5"></i>
                                <span>{{ __('Noticias') }}</span>
                            </a>
                        </nav>
                    </div>

                    @auth
                        <!-- Navegación "Creator Hub" -->
                        <div class="mb-6 pt-2 border-t border-zinc-100">
                            <div class="text-[10px] uppercase font-black tracking-wider text-zinc-400 mb-2 px-3">{{ __('Estudio de Creador') }}</div>
                            <nav class="space-y-1">
                                <a href="{{ route('creator.sales') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-zinc-700 hover:bg-zinc-100 transition-colors">
                                    <i data-lucide="bar-chart-3" class="w-4 h-4 text-zinc-500"></i>
                                    <span>{{ __('Ventas & Ingresos') }}</span>
                                </a>
                                <a href="{{ route('creator.withdrawals.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-zinc-700 hover:bg-zinc-100 transition-colors">
                                    <i data-lucide="banknote" class="w-4 h-4 text-zinc-500"></i>
                                    <span>{{ __('Retirar Dinero') }}</span>
                                </a>
                                <a href="{{ route('creator.libraries') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-zinc-700 hover:bg-zinc-100 transition-colors">
                                    <i data-lucide="folder-kanban" class="w-4 h-4 text-zinc-500"></i>
                                    <span>{{ __('Mis Librerías') }}</span>
                                </a>
                                <a href="{{ route('seller.discounts.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-zinc-700 hover:bg-zinc-100 transition-colors">
                                    <i data-lucide="percent" class="w-4 h-4 text-zinc-500"></i>
                                    <span>{{ __('Mis Descuentos') }}</span>
                                </a>
                                {{-- Reclamaciones (Deshabilitado temporalmente)
                                <a href="{{ route('creator.claims') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-zinc-700 hover:bg-zinc-100 transition-colors">
                                    <i data-lucide="scale" class="w-4 h-4 text-zinc-500"></i>
                                    <span>Reclamaciones</span>
                                </a>
                                --}}
                            </nav>
                        </div>
                    @endauth

                    <!-- Navegación "Products" -->
                    @php
                        $currentCatalogSlug = request()->route('category') ?: request('category');
                        $isAllCatalog = (request()->routeIs('marketplace.index') && !$currentCatalogSlug) || $currentCatalogSlug === 'all';
                    @endphp
                    <div>
                        <div class="text-xs font-bold text-zinc-900 mb-3 px-3">{{ __('Products') }}</div>
                        <nav class="space-y-1">
                            <a href="{{ route('marketplace.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-2xl text-sm font-semibold transition-all {{ $isAllCatalog ? 'bg-[#8be836] text-zinc-950 font-black' : 'text-zinc-600 hover:bg-zinc-100' }}">
                                <i data-lucide="layout-grid" class="w-4 h-4"></i>
                                <span>{{ __('All') }}</span>
                            </a>
                            <a href="{{ route('marketplace.category', 'sounds') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-2xl text-sm font-semibold transition-all {{ $currentCatalogSlug === 'sounds' ? 'bg-[#8be836] text-zinc-950 font-black' : 'text-zinc-600 hover:bg-zinc-100' }}">
                                <i data-lucide="music" class="w-4 h-4"></i>
                                <span>{{ __('Sounds') }}</span>
                            </a>
                            <a href="{{ route('marketplace.category', 'image') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-2xl text-sm font-semibold transition-all {{ $currentCatalogSlug === 'image' ? 'bg-[#8be836] text-zinc-950 font-black' : 'text-zinc-600 hover:bg-zinc-100' }}">
                                <i data-lucide="image" class="w-4 h-4"></i>
                                <span>{{ __('Image') }}</span>
                            </a>
                            <a href="{{ route('marketplace.category', 'videos') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-2xl text-sm font-semibold transition-all {{ $currentCatalogSlug === 'videos' ? 'bg-[#8be836] text-zinc-950 font-black' : 'text-zinc-600 hover:bg-zinc-100' }}">
                                <i data-lucide="video" class="w-4 h-4"></i>
                                <span>{{ __('Videos') }}</span>
                            </a>
                        </nav>
                    </div>
                </div>

                <!-- Botón Log out y Reportar Error en Sidebar -->
                <div class="pt-4 border-t border-zinc-100 mt-6 space-y-1">
                    <button type="button" onclick="openBugReportModal()" class="flex items-center gap-2.5 px-3 py-2 text-xs font-bold text-zinc-600 hover:text-rose-600 hover:bg-rose-50 transition-colors w-full rounded-xl cursor-pointer">
                        <i data-lucide="bug" class="w-4 h-4 text-rose-500"></i>
                        <span>{{ __('Reportar un Error') }}</span>
                    </button>

                    @auth
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex items-center gap-2.5 px-3 py-2 text-xs font-bold text-zinc-700 hover:text-zinc-950 transition-colors w-full rounded-xl hover:bg-zinc-50">
                                <i data-lucide="log-out" class="w-4 h-4 text-zinc-500"></i>
                                <span>{{ __('Cerrar Sesión') }}</span>
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="flex items-center gap-2.5 px-3 py-2 text-xs font-bold text-zinc-700 hover:text-zinc-950 transition-colors rounded-xl hover:bg-zinc-50">
                            <i data-lucide="log-in" class="w-4 h-4 text-zinc-500"></i>
                            <span>{{ __('Iniciar Sesión') }}</span>
                        </a>
                    @endauth
                </div>
            </aside>

            <!-- Contenido Central Scrollable -->
            <main class="lg:col-span-10 flex flex-col min-h-[calc(100vh-140px)]">
                <div class="flex-1">
                    @yield('content')
                </div>

                <!-- Footer Legal y Ayuda -->
                <footer class="mt-10 pt-5 border-t border-zinc-200/80 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-zinc-500">
                    <div class="flex items-center gap-2 font-semibold">
                        <span class="font-black text-zinc-900">edenti</span>
                        <span>© {{ date('Y') }}</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-4 font-semibold">
                        <a href="{{ route('legal.terms') }}" class="hover:text-zinc-900 transition-colors">{{ __('Términos') }}</a>
                        <a href="{{ route('legal.privacy') }}" class="hover:text-zinc-900 transition-colors">{{ __('Privacidad') }}</a>
                        <a href="{{ route('legal.license') }}" class="hover:text-zinc-900 transition-colors">{{ __('Licencias') }}</a>
                        <a href="{{ route('legal.help') }}" class="hover:text-zinc-900 transition-colors">{{ __('Ayuda') }}</a>
                    </div>
                </footer>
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
