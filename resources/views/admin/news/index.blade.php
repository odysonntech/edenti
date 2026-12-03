@extends('layouts.admin')

@section('content')
<div class="space-y-6">

    <!-- Encabezado -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <a href="{{ route('admin.index') }}" class="text-xs font-bold text-zinc-500 hover:text-zinc-950">← Panel Admin</a>
                <span class="text-xs text-zinc-400">•</span>
                <span class="text-xs text-zinc-400">Comunidad</span>
            </div>
            <h1 class="text-3xl font-black text-zinc-950 tracking-tight flex items-center gap-2">
                <i data-lucide="newspaper" class="w-7 h-7 text-zinc-700"></i>
                <span>Gestor de Noticias & Novedades</span>
            </h1>
            <p class="text-xs text-zinc-500 mt-1">Crea comunicados oficiales, artículos de actualización y novedades de la plataforma.</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('admin.news.create') }}" class="px-5 py-2.5 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs transition-transform hover:scale-105">
                + Redactar Noticia
            </a>
            <a href="{{ route('news.index') }}" target="_blank" class="px-4 py-2.5 rounded-full bg-white border border-zinc-200 text-zinc-700 font-bold text-xs hover:border-zinc-400 inline-flex items-center gap-1">
                <span>Ver Feed Público</span>
                <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
            </a>
        </div>
    </div>

    @if(session('status'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
            {{ session('status') }}
        </div>
    @endif

    <!-- Tabla de Noticias -->
    <div class="bg-white rounded-[32px] p-6 border border-zinc-200/80 space-y-4">
        <div class="overflow-x-auto">
            <table class="table w-full text-sm">
                <thead>
                    <tr class="border-b border-zinc-200 text-zinc-400 text-xs uppercase tracking-wider">
                        <th>Noticia</th>
                        <th>Categoría</th>
                        <th>Autor</th>
                        <th>Lecturas</th>
                        <th>Publicación</th>
                        <th>Estado</th>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($news as $item)
                        <tr class="border-b border-zinc-100 hover:bg-zinc-50 transition-colors">
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="w-12 h-12 rounded-xl bg-zinc-950 overflow-hidden flex-shrink-0">
                                        <img src="{{ $item->cover_url }}" alt="{{ $item->title }}" class="w-full h-full object-cover">
                                    </div>
                                    <div class="min-w-0">
                                        <a href="{{ route('news.show', $item->slug) }}" target="_blank" class="font-extrabold text-sm text-zinc-950 hover:text-emerald-700 block truncate max-w-sm">
                                            {{ $item->title }}
                                        </a>
                                        <span class="text-[11px] text-zinc-400 block truncate max-w-sm">
                                            {{ $item->excerpt ?: Str::limit(strip_tags($item->content), 60) }}
                                        </span>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <span class="px-2.5 py-0.5 rounded-full bg-zinc-100 text-zinc-800 font-bold text-xs">
                                    {{ $item->category }}
                                </span>
                            </td>

                            <td class="text-xs text-zinc-600 font-medium">
                                {{ $item->user->name }}
                            </td>

                            <td class="text-xs font-mono font-bold text-zinc-900">
                                <span class="inline-flex items-center gap-1">
                                    <i data-lucide="eye" class="w-3.5 h-3.5 text-zinc-400"></i>
                                    <span>{{ $item->views_count }}</span>
                                </span>
                            </td>

                            <td class="text-xs text-zinc-500">
                                {{ $item->formatted_date }}
                            </td>

                            <td>
                                <form action="{{ route('admin.news.toggle', $item) }}" method="POST">
                                    @csrf
                                    <button 
                                        type="submit" 
                                        class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider cursor-pointer border {{ $item->is_published ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : 'bg-zinc-100 text-zinc-600 border-zinc-300' }}"
                                        title="Clic para cambiar estado"
                                    >
                                        {{ $item->is_published ? 'Publicada' : 'Borrador' }}
                                    </button>
                                </form>
                            </td>

                            <td class="text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a 
                                        href="{{ route('admin.news.edit', $item) }}" 
                                        class="p-2 rounded-xl hover:bg-zinc-100 text-zinc-700 hover:text-zinc-950 transition-colors font-bold text-xs inline-flex items-center gap-1"
                                        title="Editar"
                                    >
                                        <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                        <span>Editar</span>
                                    </a>

                                    <form action="{{ route('admin.news.destroy', $item) }}" method="POST" onsubmit="return confirm('¿Seguro que deseas eliminar esta noticia?');">
                                        @csrf
                                        @method('DELETE')
                                        <button 
                                            type="submit" 
                                            class="p-2 rounded-xl hover:bg-red-50 text-red-600 transition-colors text-xs cursor-pointer font-bold inline-flex items-center justify-center"
                                            title="Eliminar"
                                        >
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-zinc-400 text-xs">
                                No hay noticias redactadas todavía. ¡Haz clic en "+ Redactar Noticia" para crear la primera!
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-4">
            {{ $news->links() }}
        </div>
    </div>

</div>
@endsection
