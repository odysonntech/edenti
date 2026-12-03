<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'edenti') }} - Panel de Administración</title>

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

        <!-- Topbar Fija del Panel de Administración -->
        <header class="sticky top-0 z-40 bg-[#ebeeed]/95 backdrop-blur-md py-3.5 mb-5 border-b border-zinc-200/60 transition-all">
            <div class="flex items-center justify-between gap-3 md:gap-4">
                
                <!-- Botón Móvil + Logo & Badge Admin -->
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
                    <span class="hidden sm:inline-flex px-3 py-1 rounded-full bg-amber-500/15 text-amber-800 text-xs font-black uppercase tracking-wider border border-amber-500/30 items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                        <span>{{ __('Panel Administrador') }}</span>
                    </span>
                </div>

                <!-- Botones y Acciones del Usuario a la Derecha -->
                <div class="flex items-center gap-2">
                    <!-- Indicador de Usuarios Conectados en Tiempo Real + Toggle Apinator -->
                    <div
                        x-data="{
                            enabled: {{ ($adminSidebarStats['realtime_enabled'] ?? true) ? 'true' : 'false' }},
                            onlineUsers: {{ (int) ($adminSidebarStats['online_users'] ?? 0) }},
                            busy: false,
                            async toggleSocket() {
                                if (this.busy) return;
                                this.busy = true;
                                try {
                                    const res = await fetch('{{ route('admin.settings.realtime.toggle') }}', {
                                        method: 'POST',
                                        headers: {
                                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                            'Accept': 'application/json',
                                            'Content-Type': 'application/json'
                                        },
                                        body: JSON.stringify({ enabled: !this.enabled })
                                    });
                                    if (res.ok) {
                                        const data = await res.json();
                                        this.enabled = !!data.enabled;
                                        this.onlineUsers = data.online_users ?? 0;
                                        if (this.enabled) {
                                            window.location.reload();
                                        }
                                    }
                                } finally {
                                    this.busy = false;
                                }
                            }
                        }"
                        @edenti-online-users.window="onlineUsers = $event.detail.count"
                        @edenti-realtime-status.window="enabled = !!$event.detail.enabled; if (!enabled) onlineUsers = 0;"
                        class="hidden md:flex items-center gap-1.5 bg-white border border-zinc-200/90 rounded-full pl-3 pr-1.5 py-1 text-xs font-bold"
                    >
                        <span class="w-2 h-2 rounded-full" :class="enabled ? 'bg-emerald-500 animate-pulse' : 'bg-zinc-400'"></span>
                        <span class="text-zinc-500">{{ __('En línea:') }}</span>
                        <span class="text-zinc-950 font-black tabular-nums" data-online-users-count x-text="onlineUsers">{{ (int) ($adminSidebarStats['online_users'] ?? 0) }}</span>
                        <button
                            type="button"
                            @click="toggleSocket()"
                            :disabled="busy"
                            class="ml-1 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wide transition-colors cursor-pointer"
                            :class="enabled ? 'bg-emerald-50 text-emerald-700 hover:bg-rose-50 hover:text-rose-700' : 'bg-rose-50 text-rose-700 hover:bg-emerald-50 hover:text-emerald-700'"
                            x-text="busy ? '...' : (enabled ? '{{ __('Socket ON') }}' : '{{ __('Socket OFF') }}')"
                            title="{{ __('Conectar o desconectar WebSocket Apinator') }}"
                        ></button>
                    </div>
                    <!-- Ganancias Totales de la Plataforma (Comisiones) -->
                    <a href="{{ route('admin.index') }}" class="flex items-center gap-2 bg-zinc-950 text-white border border-zinc-800 rounded-full px-3.5 py-2 text-xs md:text-sm font-semibold hover:border-[#8be836] transition-colors" title="{{ __('Comisiones edenti') }} ({{ $adminSidebarStats['commission_percent'] ?? '10' }}%)">
                        <i data-lucide="coins" class="w-4 h-4 text-[#8be836]"></i>
                        <span class="text-zinc-400 font-normal hidden sm:inline">{{ __('Comisiones edenti:') }}</span>
                        <span class="text-[#8be836] font-bold">${{ number_format($adminSidebarStats['platform_fees'] ?? 0, 2) }}</span>
                    </a>

                    <!-- Volver al Marketplace -->
                    <a href="{{ route('home') }}" class="hidden sm:inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white border border-zinc-200/90 text-xs font-bold text-zinc-700 hover:text-zinc-950 transition-all">
                        <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                        <span>{{ __('Ir al Marketplace') }}</span>
                    </a>

                    <!-- Acceso al Estudio de Creador -->
                    <a href="{{ route('creator.sales') }}" class="hidden md:inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-white border border-zinc-200/90 text-xs font-bold text-zinc-800 hover:text-zinc-950 transition-all">
                        <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                        <span>{{ __('Estudio Creador') }}</span>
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
                                    <span class="text-xs text-amber-700 font-bold block truncate">Administrador</span>
                                </li>
                                <li><a href="{{ route('admin.index') }}" class="font-bold text-amber-800 bg-amber-50 flex items-center gap-2"><i data-lucide="shield" class="w-4 h-4 text-amber-600"></i> Dashboard Admin</a></li>
                                <li><a href="{{ route('wallet.index') }}" class="flex items-center gap-2"><i data-lucide="wallet" class="w-4 h-4 text-zinc-500"></i> Mis Créditos (${{ number_format(auth()->user()->getWallet()->balance, 2) }})</a></li>
                                <li><a href="{{ route('library.index') }}" class="flex items-center gap-2"><i data-lucide="package" class="w-4 h-4 text-zinc-500"></i> Mis Compras / Librería</a></li>
                                <li><a href="{{ auth()->user()->profile_url }}" class="flex items-center gap-2"><i data-lucide="user" class="w-4 h-4 text-zinc-500"></i> Mi Perfil Público</a></li>
                                <li><a href="{{ route('profile.edit') }}" class="flex items-center gap-2"><i data-lucide="settings" class="w-4 h-4 text-zinc-500"></i> Ajustes de Perfil</a></li>
                                <li>
                                    <button type="button" onclick="openBugReportModal()" class="w-full text-left px-3 py-2 text-zinc-700 hover:bg-zinc-50 rounded-lg flex items-center gap-2 cursor-pointer">
                                        <i data-lucide="bug" class="w-4 h-4 text-rose-500"></i>
                                        <span>Reportar un Error</span>
                                    </button>
                                </li>
                                <li class="border-t border-zinc-100 mt-1 pt-1">
                                    <form method="POST" action="{{ route('logout') }}" class="block w-full p-0">
                                        @csrf
                                        <button type="submit" class="w-full text-left px-3 py-2 text-red-500 hover:bg-red-50 rounded-lg font-bold flex items-center gap-2 cursor-pointer transition-colors">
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

        <!-- Layout Central con Sidebar de Administración -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            
            <!-- Backdrop Móvil -->
            <div
                x-show="mobileMenuOpen"
                x-cloak
                @click="mobileMenuOpen = false"
                class="fixed inset-0 bg-zinc-950/50 backdrop-blur-xs z-40 lg:hidden"
            ></div>

            <!-- Sidebar Admin Fijo y Altura Completa -->
            <aside
                :class="mobileMenuOpen ? 'fixed inset-y-3 left-3 z-50 w-72 flex shadow-2xl' : 'hidden lg:flex'"
                class="lg:col-span-3 lg:sticky lg:top-[88px] lg:h-[calc(100vh-120px)] overflow-y-auto bg-white rounded-[32px] p-6 border border-zinc-200/80 flex-col justify-between custom-scrollbar"
            >
                
                <div class="space-y-6">
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-wider text-zinc-400 block px-3 mb-2">{{ __('Panel de Control') }}</span>
                        <nav class="space-y-1.5">
                            <!-- Dashboard General & Ganancias -->
                            <a 
                                href="{{ route('admin.index') }}" 
                                class="flex items-center gap-3 px-4 py-3 rounded-2xl font-bold text-sm transition-all {{ request()->routeIs('admin.index') ? 'bg-[#8be836] text-zinc-950 font-black' : 'text-zinc-600 hover:bg-zinc-50' }}"
                            >
                                <i data-lucide="layout-dashboard" class="w-5 h-5 flex-shrink-0"></i>
                                <span>{{ __('Dashboard & Ganancias') }}</span>
                            </a>

                            <!-- Retiros de Dinero de Creadores -->
                            <a 
                                href="{{ route('admin.withdrawals.index') }}" 
                                class="flex items-center justify-between px-4 py-3 rounded-2xl font-bold text-sm transition-all {{ request()->routeIs('admin.withdrawals.*') ? 'bg-[#8be836] text-zinc-950 font-black' : 'text-zinc-600 hover:bg-zinc-50' }}"
                            >
                                <div class="flex items-center gap-3">
                                    <i data-lucide="banknote" class="w-5 h-5 flex-shrink-0"></i>
                                    <span>{{ __('Retiros de Creadores') }}</span>
                                </div>
                                @php $pendingWithdrawalsCount = $adminSidebarStats['pending_withdrawals'] ?? 0; @endphp
                                @if($pendingWithdrawalsCount > 0)
                                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-black">
                                        {{ $pendingWithdrawalsCount }}
                                    </span>
                                @endif
                            </a>

                            <!-- Moderación de Librerías e Ítems -->
                            <a 
                                href="{{ route('admin.libraries.index') }}" 
                                class="flex items-center justify-between px-4 py-3 rounded-2xl font-bold text-sm transition-all {{ request()->routeIs('admin.libraries.*') ? 'bg-[#8be836] text-zinc-950 font-black' : 'text-zinc-600 hover:bg-zinc-50' }}"
                            >
                                <div class="flex items-center gap-3">
                                    <i data-lucide="package-search" class="w-5 h-5 flex-shrink-0"></i>
                                    <span>{{ __('Librerías & Ítems') }}</span>
                                </div>
                                @php $blockedCount = $adminSidebarStats['blocked_products'] ?? 0; @endphp
                                @if($blockedCount > 0)
                                    <span class="px-2 py-0.5 rounded-full bg-red-100 text-red-700 text-[10px] font-black">
                                        {{ $blockedCount }}
                                    </span>
                                @endif
                            </a>

                            {{-- Reclamaciones DMCA / Copyright (Deshabilitado temporalmente)
                            <a 
                                href="{{ route('admin.copyright.index') }}" 
                                class="flex items-center justify-between px-4 py-3 rounded-2xl font-bold text-sm transition-all {{ request()->routeIs('admin.copyright.*') ? 'bg-[#8be836] text-zinc-950 font-black' : 'text-zinc-600 hover:bg-zinc-50' }}"
                            >
                                <div class="flex items-center gap-3">
                                    <i data-lucide="scale" class="w-5 h-5 flex-shrink-0"></i>
                                    <span>Reclamaciones DMCA</span>
                                </div>
                                @php $pendingClaims = $adminSidebarStats['pending_claims'] ?? 0; @endphp
                                @if($pendingClaims > 0)
                                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-black">
                                        {{ $pendingClaims }}
                                    </span>
                                @endif
                            </a>
                            --}}

                            <!-- Noticias y Anuncios -->
                            <a 
                                href="{{ route('admin.news.index') }}" 
                                class="flex items-center gap-3 px-4 py-3 rounded-2xl font-bold text-sm transition-all {{ request()->routeIs('admin.news.*') ? 'bg-[#8be836] text-zinc-950 font-black' : 'text-zinc-600 hover:bg-zinc-50' }}"
                            >
                                <i data-lucide="newspaper" class="w-5 h-5 flex-shrink-0"></i>
                                <span>{{ __('Gestor de Noticias') }}</span>
                            </a>

                            <!-- Categorías y Subcategorías -->
                            <a 
                                href="{{ route('admin.categories') }}" 
                                class="flex items-center gap-3 px-4 py-3 rounded-2xl font-bold text-sm transition-all {{ request()->routeIs('admin.categories') ? 'bg-[#8be836] text-zinc-950 font-black' : 'text-zinc-600 hover:bg-zinc-50' }}"
                            >
                                <i data-lucide="tags" class="w-5 h-5 flex-shrink-0"></i>
                                <span>{{ __('Categorías & Subcategorías') }}</span>
                            </a>

                            <!-- Descuentos Oficiales de Plataforma -->
                            <a 
                                href="{{ route('admin.discounts') }}" 
                                class="flex items-center gap-3 px-4 py-3 rounded-2xl font-bold text-sm transition-all {{ request()->routeIs('admin.discounts') ? 'bg-[#8be836] text-zinc-950 font-black' : 'text-zinc-600 hover:bg-zinc-50' }}"
                            >
                                <i data-lucide="percent" class="w-5 h-5 flex-shrink-0"></i>
                                <span>{{ __('Descuentos de Plataforma') }}</span>
                            </a>

                            <!-- Reportes de Errores -->
                            <a 
                                href="{{ route('admin.bug-reports.index') }}" 
                                class="flex items-center justify-between px-4 py-3 rounded-2xl font-bold text-sm transition-all {{ request()->routeIs('admin.bug-reports.*') ? 'bg-[#8be836] text-zinc-950 font-black' : 'text-zinc-600 hover:bg-zinc-50' }}"
                            >
                                <div class="flex items-center gap-3">
                                    <i data-lucide="bug" class="w-5 h-5 flex-shrink-0"></i>
                                    <span>{{ __('Reportes de Errores') }}</span>
                                </div>
                                @php $openBugsCount = $adminSidebarStats['open_bugs'] ?? 0; @endphp
                                @if($openBugsCount > 0)
                                    <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-black">
                                        {{ $openBugsCount }}
                                    </span>
                                @endif
                            </a>

                            <!-- Solicitudes de Verificación -->
                            <a 
                                href="{{ route('admin.verifications.index') }}" 
                                class="flex items-center justify-between px-4 py-3 rounded-2xl font-bold text-sm transition-all {{ request()->routeIs('admin.verifications.*') ? 'bg-[#8be836] text-zinc-950 font-black' : 'text-zinc-600 hover:bg-zinc-50' }}"
                            >
                                <div class="flex items-center gap-3">
                                    <i data-lucide="badge-check" class="w-5 h-5 flex-shrink-0 text-sky-600"></i>
                                    <span>{{ __('Verificaciones') }}</span>
                                </div>
                                @php $pendingVerifsCount = $adminSidebarStats['pending_verifications'] ?? 0; @endphp
                                @if($pendingVerifsCount > 0)
                                    <span class="px-2 py-0.5 rounded-full bg-sky-100 text-sky-800 text-[10px] font-black">
                                        {{ $pendingVerifsCount }}
                                    </span>
                                @endif
                            </a>

                            <!-- Usuarios & Roles -->
                            <a 
                                href="{{ route('admin.users') }}" 
                                class="flex items-center gap-3 px-4 py-3 rounded-2xl font-bold text-sm transition-all {{ request()->routeIs('admin.users*') ? 'bg-[#8be836] text-zinc-950 font-black' : 'text-zinc-600 hover:bg-zinc-50' }}"
                            >
                                <i data-lucide="users" class="w-5 h-5 flex-shrink-0"></i>
                                <span>{{ __('Usuarios & Roles') }}</span>
                            </a>
                        </nav>
                    </div>
                </div>

                <div class="border-t border-zinc-100 pt-5 space-y-2 mt-6">
                    <span class="text-[10px] font-black uppercase tracking-wider text-zinc-400 block px-3">{{ __('Accesos Directos') }}</span>
                    
                    <a href="{{ route('home') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-semibold text-zinc-600 hover:bg-zinc-50 transition-colors">
                        <i data-lucide="shopping-cart" class="w-4 h-4 text-zinc-500"></i>
                        <span>{{ __('Ir al Marketplace') }}</span>
                    </a>

                    <a href="{{ route('creator.sales') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-semibold text-zinc-600 hover:bg-zinc-50 transition-colors">
                        <i data-lucide="bar-chart-3" class="w-4 h-4 text-zinc-500"></i>
                        <span>{{ __('Estudio de Creador') }}</span>
                    </a>

                    <a href="{{ route('wallet.index') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-semibold text-zinc-600 hover:bg-zinc-50 transition-colors">
                        <i data-lucide="wallet" class="w-4 h-4 text-zinc-500"></i>
                        <span>{{ __('Mis Créditos Personales') }}</span>
                    </a>

                    <button type="button" onclick="openBugReportModal()" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-semibold text-zinc-600 hover:text-rose-600 hover:bg-rose-50 transition-colors w-full text-left cursor-pointer">
                        <i data-lucide="bug" class="w-4 h-4 text-rose-500"></i>
                        <span>{{ __('Reportar un Error') }}</span>
                    </button>
                </div>

            </aside>

            <!-- Área de Contenido Principal del Admin -->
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
</body>
</html>
