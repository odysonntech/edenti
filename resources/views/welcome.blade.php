<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'edenti') }} - Creative Digital Marketplace</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        <!-- Styles & Scripts -->
        @include('layouts.partials.theme-script')
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans bg-[#ebeeed] text-zinc-900 antialiased min-h-screen flex flex-col justify-between p-6">
        <header class="w-full max-w-5xl mx-auto flex items-center justify-between py-2">
            <a href="{{ route('home') }}" class="text-2xl font-black tracking-tight text-zinc-950 hover:opacity-80 transition-opacity">
                edenti
            </a>

            <nav class="flex items-center gap-2">
                <x-theme-toggle :compact="true" />
                @if (Route::has('login'))
                    @auth
                        <a href="{{ route('home') }}" class="px-5 py-2.5 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs transition-all">
                            Ir al Marketplace
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="px-5 py-2.5 rounded-full bg-white border border-zinc-200/90 hover:border-zinc-400 text-zinc-800 font-bold text-xs transition-all">
                            Iniciar Sesión
                        </a>

                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="px-5 py-2.5 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs transition-all">
                                Registrarse
                            </a>
                        @endif
                    @endauth
                @endif
            </nav>
        </header>

        <main class="w-full max-w-5xl mx-auto my-10">
            <div class="bg-white rounded-[36px] border border-zinc-200/80 p-8 md:p-14 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-7 space-y-5">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#8be836]/25 border border-[#8be836]/40 text-zinc-950 text-xs font-black uppercase tracking-wider">
                        <span class="w-2 h-2 rounded-full bg-[#8be836]"></span>
                        Creative Digital Marketplace
                    </span>

                    <h1 class="text-4xl md:text-5xl font-black text-zinc-950 tracking-tight leading-tight">
                        Compra y vende librerías digitales de alto impacto.
                    </h1>

                    <p class="text-sm text-zinc-500 leading-relaxed max-w-xl">
                        Descubre packs de sonidos, música, recursos gráficos, plantillas y modelos 3D creados por artistas independientes con descarga inmediata y créditos integrados.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <a href="{{ route('home') }}" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-sm transition-all">
                            Explorar Catálogo
                        </a>
                        @guest
                            <a href="{{ route('register') }}" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-zinc-900 hover:bg-black text-white font-bold text-sm transition-all">
                                Crear Cuenta Gratis
                            </a>
                        @endguest
                    </div>
                </div>

                <div class="lg:col-span-5 grid grid-cols-2 gap-3">
                    <div class="p-5 rounded-3xl bg-zinc-50 border border-zinc-200/80 space-y-2">
                        <div class="w-10 h-10 rounded-2xl bg-[#8be836]/25 text-zinc-950 flex items-center justify-center">
                            <i data-lucide="music" class="w-5 h-5"></i>
                        </div>
                        <div class="font-black text-sm text-zinc-950">Audio & Samples</div>
                        <p class="text-xs text-zinc-500">Packs completos o ítems individuales listos para producción.</p>
                    </div>
                    <div class="p-5 rounded-3xl bg-zinc-50 border border-zinc-200/80 space-y-2">
                        <div class="w-10 h-10 rounded-2xl bg-zinc-900 text-[#8be836] flex items-center justify-center">
                            <i data-lucide="image" class="w-5 h-5"></i>
                        </div>
                        <div class="font-black text-sm text-zinc-950">Arte & 3D</div>
                        <p class="text-xs text-zinc-500">Portadas, mockups, texturas y recursos visuales editables.</p>
                    </div>
                    <div class="p-5 rounded-3xl bg-zinc-50 border border-zinc-200/80 space-y-2">
                        <div class="w-10 h-10 rounded-2xl bg-zinc-900 text-[#8be836] flex items-center justify-center">
                            <i data-lucide="wallet" class="w-5 h-5"></i>
                        </div>
                        <div class="font-black text-sm text-zinc-950">Billetera Dual</div>
                        <p class="text-xs text-zinc-500">Créditos de compra y ganancias de creador en un solo lugar.</p>
                    </div>
                    <div class="p-5 rounded-3xl bg-zinc-50 border border-zinc-200/80 space-y-2">
                        <div class="w-10 h-10 rounded-2xl bg-[#8be836]/25 text-zinc-950 flex items-center justify-center">
                            <i data-lucide="shield-check" class="w-5 h-5"></i>
                        </div>
                        <div class="font-black text-sm text-zinc-950">Descarga Segura</div>
                        <p class="text-xs text-zinc-500">Protección DMCA y acceso privado a todos tus archivos.</p>
                    </div>
                </div>
            </div>
        </main>

        <footer class="w-full max-w-5xl mx-auto text-center text-xs text-zinc-400 font-semibold py-2">
            © {{ date('Y') }} edenti — Creative Digital Marketplace
        </footer>
    </body>
</html>
