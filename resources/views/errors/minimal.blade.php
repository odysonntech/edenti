<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>@yield('code') - @yield('title') | {{ config('app.name', 'edenti') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        <!-- Scripts & Styles -->
        @include('layouts.partials.theme-script')
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans bg-[#ebeeed] text-zinc-900 antialiased min-h-screen flex flex-col items-center justify-center p-6">
        <div class="fixed top-5 right-5 z-50">
            <x-theme-toggle :compact="true" />
        </div>
        <div class="mb-6 text-center">
            <a href="{{ url('/') }}" class="text-3xl font-black tracking-tight text-zinc-950 hover:opacity-80 transition-opacity">
                edenti
            </a>
        </div>

        <div class="w-full max-w-md bg-white border border-zinc-200/80 rounded-[32px] p-8 md:p-10 text-center space-y-5">
            <div class="inline-flex items-center justify-center px-4 py-1.5 rounded-full bg-[#8be836]/25 border border-[#8be836]/40 text-zinc-950 text-xs font-black uppercase tracking-wider">
                Error @yield('code')
            </div>

            <div class="space-y-2">
                <h1 class="text-3xl font-black text-zinc-950 tracking-tight">@yield('title')</h1>
                <p class="text-xs text-zinc-500 leading-relaxed">@yield('message')</p>
            </div>

            <div class="pt-2 flex flex-col sm:flex-row items-center justify-center gap-2.5">
                <a href="{{ url('/') }}" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs transition-all">
                    Volver al Marketplace
                </a>
                <button type="button" onclick="window.history.back()" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-3 rounded-full bg-white border border-zinc-200/90 hover:border-zinc-400 text-zinc-800 font-bold text-xs transition-all cursor-pointer">
                    Regresar
                </button>
            </div>
        </div>
    </body>
</html>
