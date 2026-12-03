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
    <body class="font-sans bg-[#ebeeed] text-zinc-900 antialiased">
        <div class="fixed top-5 right-5 z-50 flex items-center gap-2">
            <x-language-toggle :compact="true" />
            <x-theme-toggle :compact="true" />
        </div>
        <div class="min-h-screen flex flex-col sm:justify-center items-center p-6">
            <div class="mb-6 text-center">
                <a href="{{ route('home') }}" class="text-4xl font-black tracking-tight text-zinc-950 inline-block hover:opacity-80 transition-opacity">
                    edenti
                </a>
                <p class="text-xs text-zinc-500 font-semibold mt-1">{{ __('Plataforma de Recursos y Créditos Digitales') }}</p>
            </div>

            <div class="w-full sm:max-w-md bg-white border border-zinc-200/80 overflow-hidden rounded-[32px] p-8">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
