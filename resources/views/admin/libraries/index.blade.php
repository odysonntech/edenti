@extends('layouts.admin')

@section('content')
<div class="space-y-6">

    <!-- Top Header -->
    <div class="bg-white rounded-[32px] p-6 md:p-8 border border-zinc-200/80 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="inline-block px-3 py-1 rounded-full bg-zinc-900 text-white text-[10px] font-black uppercase tracking-wider">
                    Panel Admin
                </span>
                <span class="text-xs text-zinc-400 font-bold">• Moderación de Contenido</span>
            </div>
            <h1 class="text-2xl md:text-3xl font-black text-zinc-950 tracking-tight">Administración de Librerías & Ítems</h1>
            <p class="text-xs text-zinc-500 mt-1">Control de catálogo, ocultación, creación y bloqueo de librerías e ítems individuales.</p>
        </div>

        <div class="flex items-center gap-3">
            {{-- Reclamaciones de Derechos (Deshabilitado temporalmente)
            <a href="{{ route('admin.copyright.index') }}" class="px-4 py-2.5 rounded-full bg-red-50 hover:bg-red-100 text-red-700 text-xs font-black transition-colors border border-red-200 flex items-center gap-1.5">
                <i data-lucide="scale" class="w-3.5 h-3.5"></i> Reclamaciones de Derechos
            </a>
            --}}
            <a href="{{ route('admin.libraries.create') }}" class="px-5 py-2.5 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs transition-all cursor-pointer">
                + Crear Nueva Librería
            </a>
        </div>
    </div>

    <!-- Estadísticas de Moderación -->
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
        <a href="{{ route('admin.libraries.index') }}" class="p-4 rounded-2xl border {{ !$status || $status === 'all' ? 'border-zinc-950 bg-zinc-950 text-white' : 'border-zinc-200/80 bg-white text-zinc-900' }} transition-all">
            <span class="text-[10px] font-bold uppercase tracking-wider block opacity-70">Total Librerías</span>
            <span class="text-2xl font-black">{{ $stats['total'] }}</span>
        </a>

        <a href="{{ route('admin.libraries.index', ['status' => 'published']) }}" class="p-4 rounded-2xl border {{ $status === 'published' ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-zinc-200/80 bg-white text-emerald-800' }} transition-all">
            <span class="text-[10px] font-bold uppercase tracking-wider block opacity-70">Publicadas</span>
            <span class="text-2xl font-black">{{ $stats['published'] }}</span>
        </a>

        <a href="{{ route('admin.libraries.index', ['status' => 'hidden']) }}" class="p-4 rounded-2xl border {{ $status === 'hidden' ? 'border-amber-500 bg-amber-500 text-white' : 'border-zinc-200/80 bg-white text-amber-800' }} transition-all">
            <span class="text-[10px] font-bold uppercase tracking-wider block opacity-70">Ocultas</span>
            <span class="text-2xl font-black">{{ $stats['hidden'] }}</span>
        </a>

        <a href="{{ route('admin.libraries.index', ['status' => 'blocked']) }}" class="p-4 rounded-2xl border {{ $status === 'blocked' ? 'border-red-600 bg-red-600 text-white' : 'border-zinc-200/80 bg-white text-red-700' }} transition-all">
            <span class="text-[10px] font-bold uppercase tracking-wider block opacity-70">Bloqueadas</span>
            <span class="text-2xl font-black">{{ $stats['blocked'] }}</span>
        </a>

        <div class="p-4 rounded-2xl border border-zinc-200/80 bg-white col-span-2 sm:col-span-1">
            <span class="text-[10px] font-bold text-zinc-400 uppercase tracking-wider block">Total Ítems en BD</span>
            <span class="text-2xl font-black text-zinc-900">{{ $stats['total_items'] }}</span>
        </div>
    </div>

    @if(session('status'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
            {{ session('status') }}
        </div>
    @endif

    <!-- Filtros y Búsqueda -->
    <div class="bg-white rounded-[28px] p-5 border border-zinc-200/80 flex flex-col md:flex-row items-center justify-between gap-4">
        <form method="GET" action="{{ route('admin.libraries.index') }}" class="flex flex-wrap items-center gap-3 w-full">
            <input type="hidden" name="status" value="{{ $status }}">
            
            <div class="flex-1 min-w-[200px]">
                <input 
                    type="text" 
                    name="q" 
                    value="{{ $search }}" 
                    placeholder="Buscar por título o creador..." 
                    class="w-full bg-zinc-50 border border-zinc-200 rounded-xl px-3.5 py-2 text-xs font-semibold focus:outline-none focus:ring-1 focus:ring-[#8be836]"
                >
            </div>

            <div>
                <select name="category_id" class="bg-zinc-50 border border-zinc-200 rounded-xl px-3 py-2 text-xs font-semibold focus:outline-none">
                    <option value="all">Todas las categorías</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ (string)$categoryId === (string)$cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="px-5 py-2 bg-zinc-900 hover:bg-black text-white text-xs font-bold rounded-xl transition-colors cursor-pointer">
                Filtrar
            </button>

            @if($search || ($status && $status !== 'all') || ($categoryId && $categoryId !== 'all'))
                <a href="{{ route('admin.libraries.index') }}" class="text-xs font-bold text-zinc-500 hover:text-zinc-900">
                    Limpiar
                </a>
            @endif
        </form>
    </div>

    <!-- Tabla de Librerías -->
    <div class="bg-white rounded-[32px] p-6 border border-zinc-200/80 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table w-full text-xs">
                <thead>
                    <tr class="text-zinc-400 border-b border-zinc-100 uppercase tracking-wider text-[10px]">
                        <th>Librería</th>
                        <th>Creador</th>
                        <th>Categoría</th>
                        <th>Ítems</th>
                        <th>Precio</th>
                        <th>Ventas</th>
                        <th>Estado</th>
                        <th class="text-right">Acciones de Moderación</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse($products as $prod)
                        <tr class="hover:bg-zinc-50/60 {{ $prod->isBlocked() ? 'bg-red-50/20' : '' }}">
                            <td>
                                <div class="flex items-center gap-3">
                                    @php
                                        $adminPreviewType = $prod->quick_preview_type;
                                        $adminPreviewUrl = $prod->quick_preview_url;
                                    @endphp
                                    <div class="w-12 h-12 rounded-xl bg-black overflow-hidden flex-shrink-0 border border-zinc-200 relative group/thumb">
                                        <img src="{{ $prod->cover_url }}" alt="{{ $prod->title }}" class="w-full h-full object-cover">
                                        @if($adminPreviewType && $adminPreviewUrl)
                                            <button
                                                type="button"
                                                onclick='window.openMediaPreview({!! \App\Support\MediaPreview::jsonPayload($adminPreviewUrl, $adminPreviewType, $prod->title, $prod->user->name ?? "Creador", $prod->cover_url, route("admin.libraries.show", $prod)) !!})'
                                                class="absolute inset-0 bg-black/55 text-white flex items-center justify-center opacity-0 group-hover/thumb:opacity-100 transition-opacity cursor-pointer"
                                                title="{{ \App\Support\MediaPreview::label($adminPreviewType) }}"
                                            >
                                                @if($adminPreviewType === 'image')
                                                    <i data-lucide="maximize-2" class="w-3.5 h-3.5 text-[#8be836]"></i>
                                                @else
                                                    <i data-lucide="play" class="w-3.5 h-3.5 fill-current text-[#8be836]"></i>
                                                @endif
                                            </button>
                                        @endif
                                    </div>
                                    <div>
                                        <a href="{{ route('admin.libraries.show', $prod) }}" class="font-extrabold text-zinc-950 hover:underline">
                                            {{ $prod->title }}
                                        </a>
                                        <span class="block text-[10px] text-zinc-400">{{ $prod->type_label }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="font-bold text-zinc-800">{{ $prod->user->name }}</span>
                                <span class="block text-[10px] text-zinc-400">{{ $prod->user->email }}</span>
                            </td>
                            <td>
                                <span class="px-2 py-0.5 rounded-full bg-zinc-100 font-bold text-zinc-700 text-[10px]">
                                    {{ $prod->category->name }}
                                </span>
                            </td>
                            <td class="font-black text-zinc-900">
                                {{ $prod->items->count() }}
                            </td>
                            <td class="font-black text-zinc-950">
                                ${{ number_format($prod->price, 2) }}
                            </td>
                            <td class="font-bold text-zinc-600">
                                {{ $prod->sales_count }}
                            </td>
                            <td>
                                @if($prod->isBlocked())
                                    <span class="badge badge-error text-white font-black text-[10px] uppercase">Bloqueada</span>
                                @elseif($prod->isHidden())
                                    <span class="badge badge-warning font-bold text-[10px]">Oculta</span>
                                @else
                                    <span class="badge badge-success text-white font-bold text-[10px]">Publicada</span>
                                @endif
                            </td>
                            <td class="text-right space-x-1">
                                <!-- Ver e Ítems -->
                                <a href="{{ route('admin.libraries.show', $prod) }}" class="px-3 py-1 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-800 font-bold text-[11px] inline-block">
                                    Gestionar Ítems ({{ $prod->items->count() }})
                                </a>

                                <!-- Acciones Rápidas de Estado -->
                                <div class="inline-block" x-data="{ openModal: false, selectedStatus: '{{ $prod->status }}', reason: '{{ addslashes($prod->moderation_reason ?? '') }}' }">
                                    <button @click="openModal = true" class="px-2.5 py-1 rounded-lg {{ $prod->isBlocked() ? 'bg-red-100 text-red-700' : 'bg-zinc-100 text-zinc-700' }} hover:bg-zinc-200 font-bold text-[11px] cursor-pointer inline-flex items-center gap-1">
                                        <span>Moderar</span>
                                        <i data-lucide="settings" class="w-3 h-3"></i>
                                    </button>

                                    <!-- Modal de cambio de estado -->
                                    <div x-show="openModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 text-left" style="display: none;">
                                        <div @click.away="openModal = false" class="bg-white rounded-3xl p-6 max-w-sm w-full space-y-4 border border-zinc-200">
                                            <h3 class="font-black text-sm text-zinc-950">Moderar Librería: {{ $prod->title }}</h3>

                                            <form action="{{ route('admin.libraries.status', $prod) }}" method="POST" class="space-y-3">
                                                @csrf
                                                <div>
                                                    <label class="block text-[11px] font-bold text-zinc-700 mb-1">Estado:</label>
                                                    <select name="status" x-model="selectedStatus" class="w-full bg-zinc-50 border border-zinc-200 rounded-xl p-2 text-xs font-semibold">
                                                        <option value="published">Publicada (Activa y Visible)</option>
                                                        <option value="hidden">Oculta (No listada en Marketplace)</option>
                                                        <option value="blocked">Bloqueada (Usuario no puede usarla ni venderla)</option>
                                                    </select>
                                                </div>

                                                <div x-show="selectedStatus === 'blocked'">
                                                    <label class="block text-[11px] font-bold text-red-700 mb-1">Motivo del Bloqueo *</label>
                                                    <textarea name="moderation_reason" x-model="reason" rows="2" placeholder="Infracción de derechos, contenido prohibido, etc." class="w-full bg-zinc-50 border border-red-200 rounded-xl p-2 text-xs"></textarea>
                                                </div>

                                                <div class="flex justify-end gap-2 pt-2">
                                                    <button type="button" @click="openModal = false" class="px-3 py-1.5 text-xs font-bold text-zinc-500">Cancelar</button>
                                                    <button type="submit" class="px-4 py-1.5 rounded-full bg-zinc-950 text-white font-bold text-xs">Guardar</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- Eliminar -->
                                <form action="{{ route('admin.libraries.destroy', $prod) }}" method="POST" onsubmit="return confirm('¿Seguro que deseas eliminar definitivamente esta librería y todos sus ítems?');" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-500 hover:text-red-700 font-bold p-1 cursor-pointer inline-flex items-center justify-center align-middle" title="Eliminar librería">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-10 text-zinc-400">
                                No se encontraron librerías con los filtros seleccionados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $products->links() }}
        </div>
    </div>

</div>
@endsection
