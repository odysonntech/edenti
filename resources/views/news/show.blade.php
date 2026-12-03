@extends('layouts.edenti')

@section('content')
<div class="max-w-4xl mx-auto space-y-8">

    <!-- Navegación de retorno -->
    <div>
        <a href="{{ route('news.index') }}" class="inline-flex items-center gap-2 text-xs font-bold text-zinc-600 hover:text-zinc-950 transition-colors">
            ← Volver a Noticias & Novedades
        </a>
    </div>

    <!-- Artículo Principal -->
    <article class="bg-white rounded-[36px] overflow-hidden border border-zinc-200/80 space-y-8 pb-10">
        
        <!-- Portada -->
        <div class="aspect-[21/9] w-full bg-zinc-950 overflow-hidden relative">
            <img src="{{ $news->cover_url }}" alt="{{ $news->title }}" class="w-full h-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent"></div>
            <div class="absolute bottom-6 left-6 right-6">
                <span class="px-3.5 py-1 rounded-full bg-[#8be836] text-zinc-950 text-xs font-black uppercase tracking-wider ">
                    {{ $news->category }}
                </span>
            </div>
        </div>

        <div class="px-6 md:px-12 space-y-6">
            <!-- Título y Metadatos -->
            <div class="space-y-3 border-b border-zinc-100 pb-6">
                <h1 class="text-3xl md:text-5xl font-black text-zinc-950 tracking-tight leading-tight">
                    {{ $news->title }}
                </h1>

                <div class="flex items-center gap-4 text-xs text-zinc-500 font-semibold flex-wrap">
                    <span class="inline-flex items-center gap-1.5">
                        <i data-lucide="pen-line" class="w-3.5 h-3.5"></i> Redactado por: <strong class="text-zinc-900">{{ $news->user->name }}</strong>
                    </span>
                    <span>•</span>
                    <span class="inline-flex items-center gap-1.5"><i data-lucide="calendar" class="w-3.5 h-3.5"></i> Publicado el {{ $news->formatted_date }}</span>
                    <span>•</span>
                    <span class="inline-flex items-center gap-1.5"><i data-lucide="eye" class="w-3.5 h-3.5"></i> {{ $news->views_count }} lecturas</span>
                </div>
            </div>

            <!-- Extracto destacado -->
            @if($news->excerpt)
                <div class="p-5 rounded-2xl bg-[#f5f8f3] border-l-4 border-[#8be836] text-zinc-800 font-semibold text-sm leading-relaxed">
                    {{ $news->excerpt }}
                </div>
            @endif

            <!-- Contenido del Artículo -->
            <div class="prose prose-zinc max-w-none text-zinc-800 leading-relaxed space-y-4 text-sm md:text-base font-normal">
                {!! Str::contains($news->content, '<') ? \App\Support\HtmlSanitizer::sanitize($news->content) : nl2br(e($news->content)) !!}
            </div>
        </div>

    </article>

    <!-- Artículos Relacionados -->
    @if($related->count() > 0)
        <div class="space-y-4 pt-4">
            <h3 class="text-xl font-black text-zinc-950">Más noticias de {{ $news->category }}</h3>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach($related as $rel)
                    <a href="{{ route('news.show', $rel->slug) }}" class="bg-white rounded-2xl p-4 border border-zinc-200/80 transition-all space-y-2 block">
                        <span class="text-[10px] text-zinc-400 font-bold uppercase">{{ $rel->formatted_date }}</span>
                        <h4 class="font-extrabold text-xs text-zinc-900 line-clamp-2">{{ $rel->title }}</h4>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

</div>
@endsection
