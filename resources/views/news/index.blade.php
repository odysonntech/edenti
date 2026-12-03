@extends('layouts.edenti')

@section('content')
<div class="space-y-8 max-w-6xl mx-auto">

    <!-- Hero Noticias -->
    <div class="p-8 md:p-12 rounded-[36px] bg-gradient-to-r from-zinc-950 via-zinc-900 to-zinc-950 text-white relative overflow-hidden border border-zinc-800">
        <div class="relative z-10 max-w-2xl space-y-3">
            <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full bg-[#8be836]/20 text-[#8be836] text-xs font-black uppercase tracking-wider border border-[#8be836]/30">
                <i data-lucide="newspaper" class="w-3.5 h-3.5"></i> {{ __('Novedades de la Comunidad') }}
            </span>
            <h1 class="text-3xl md:text-5xl font-black tracking-tight leading-tight">
                {{ __('Noticias & Actualizaciones de edenti') }}
            </h1>
            <p class="text-sm md:text-base text-zinc-400 font-medium leading-relaxed">
                {{ __('Entérate antes que nadie de nuevas funciones, promociones, lanzamientos de librerías exclusivas y consejos para creadores.') }}
            </p>
        </div>

        <div class="absolute -right-10 -bottom-10 w-80 h-80 rounded-full bg-[#8be836]/10 blur-3xl pointer-events-none"></div>
    </div>

    <!-- Barra de Filtros y Búsqueda -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
        <!-- Categorías Pills con Swiper -->
        <x-pill-swiper class="w-full sm:flex-1 min-w-0">
            <div class="swiper-slide">
                <a 
                    href="{{ route('news.index') }}" 
                    @if(!request('category')) data-active-pill="true" @endif
                    class="inline-flex items-center px-4 py-2 rounded-full text-xs font-bold transition-all whitespace-nowrap {{ !request('category') ? 'bg-[#8be836] text-zinc-950' : 'bg-white text-zinc-700 border border-zinc-200 hover:border-zinc-400' }}"
                >
                    {{ __('Todas') }}
                </a>
            </div>
            @foreach($categories as $cat)
                <div class="swiper-slide">
                    <a 
                        href="{{ route('news.index', ['category' => $cat]) }}" 
                        @if(request('category') === $cat) data-active-pill="true" @endif
                        class="inline-flex items-center px-4 py-2 rounded-full text-xs font-bold transition-all whitespace-nowrap {{ request('category') === $cat ? 'bg-[#8be836] text-zinc-950' : 'bg-white text-zinc-700 border border-zinc-200 hover:border-zinc-400' }}"
                    >
                        {{ $cat }}
                    </a>
                </div>
            @endforeach
        </x-pill-swiper>

        <!-- Buscador de Noticias -->
        <form action="{{ route('news.index') }}" method="GET" class="w-full sm:w-72">
            @if(request('category'))
                <input type="hidden" name="category" value="{{ request('category') }}">
            @endif
            <div class="relative">
                <input 
                    type="search" 
                    name="q" 
                    value="{{ request('q') }}" 
                    placeholder="{{ __('Buscar noticias...') }}" 
                    class="w-full bg-white border border-zinc-200 rounded-full py-2.5 pl-10 pr-4 text-xs font-semibold focus:outline-none focus:border-[#8be836] "
                >
                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-zinc-400">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </span>
            </div>
        </form>
    </div>

    <!-- Grid de Noticias -->
    @if($news->count() > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($news as $article)
                <article class="bg-white rounded-[28px] overflow-hidden border border-zinc-200/80 transition-all duration-300 flex flex-col group">
                    
                    <!-- Imagen de Portada -->
                    <a href="{{ route('news.show', $article->slug) }}" class="aspect-[16/9] w-full bg-zinc-950 overflow-hidden block relative">
                        <img 
                            src="{{ $article->cover_url }}" 
                            alt="{{ $article->title }}" 
                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                        >
                        <span class="absolute top-3 left-3 px-3 py-1 rounded-full bg-zinc-950/80 backdrop-blur-md text-white text-[10px] font-black uppercase tracking-wider">
                            {{ $article->category }}
                        </span>
                    </a>

                    <!-- Contenido -->
                    <div class="p-6 flex-1 flex flex-col justify-between space-y-4">
                        <div class="space-y-2">
                            <div class="text-[11px] text-zinc-400 font-semibold flex items-center gap-2">
                                <span>{{ $article->formatted_date }}</span>
                                <span>•</span>
                                <span>{{ $article->views_count }} lecturas</span>
                            </div>

                            <h3 class="text-lg font-black text-zinc-950 group-hover:text-emerald-700 transition-colors line-clamp-2">
                                <a href="{{ route('news.show', $article->slug) }}">
                                    {{ $article->title }}
                                </a>
                            </h3>

                            <p class="text-xs text-zinc-600 line-clamp-3 leading-relaxed">
                                {{ $article->excerpt ?: Str::limit(strip_tags($article->content), 120) }}
                            </p>
                        </div>

                        <div class="pt-2 border-t border-zinc-100 flex items-center justify-between">
                            <span class="text-xs font-bold text-zinc-800">
                                Por: {{ $article->user->name }}
                            </span>
                            <a href="{{ route('news.show', $article->slug) }}" class="text-xs font-black text-zinc-950 hover:text-emerald-700 inline-flex items-center gap-1">
                                Leer artículo →
                            </a>
                        </div>
                    </div>

                </article>
            @endforeach
        </div>

        <div class="pt-4">
            {{ $news->links() }}
        </div>
    @else
        <div class="bg-white rounded-[32px] p-16 text-center border border-zinc-200/80 space-y-3">
            <div class="w-16 h-16 rounded-full bg-zinc-100 flex items-center justify-center mx-auto text-zinc-400">
                <i data-lucide="newspaper" class="w-7 h-7"></i>
            </div>
            <h3 class="text-lg font-black text-zinc-900">No hay noticias publicadas en esta sección</h3>
            <p class="text-xs text-zinc-500 max-w-sm mx-auto">
                Pronto publicaremos novedades, promociones y actualizaciones para toda la comunidad.
            </p>
        </div>
    @endif

</div>
@endsection
