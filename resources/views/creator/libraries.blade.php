@extends('layouts.creator')

@section('content')
<div class="space-y-8">

    <!-- Encabezado -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-black text-zinc-950 tracking-tight">Mis Librerías & Colecciones</h1>
            <p class="text-xs text-zinc-500 mt-1">Gestiona el estado, los ítems individuales, precios y visibilidad de tu catálogo.</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('products.create') }}" class="px-5 py-2.5 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs transition-transform hover:scale-105">
                + Crear Nueva Librería
            </a>
        </div>
    </div>

    <!-- Analítica Global de Vistas, Previews y Conversión -->
    @if(!empty($libraryAnalytics['summary']))
        @php $aSum = $libraryAnalytics['summary']; @endphp
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-3xl p-5 border border-zinc-200/80">
                <div class="flex items-center justify-between text-zinc-400 text-[11px] font-bold uppercase tracking-wider">
                    <span>{{ __('Vistas Totales') }}</span>
                    <i data-lucide="eye" class="w-4 h-4 text-zinc-500"></i>
                </div>
                <div class="text-2xl font-black text-zinc-950 mt-1 tabular-nums">{{ number_format($aSum['total_views']) }}</div>
                <p class="text-[11px] text-zinc-500 mt-0.5">{{ __('Visitas a tus librerías') }}</p>
            </div>
            <div class="bg-white rounded-3xl p-5 border border-zinc-200/80">
                <div class="flex items-center justify-between text-zinc-400 text-[11px] font-bold uppercase tracking-wider">
                    <span>{{ __('Previews Reproducidos') }}</span>
                    <i data-lucide="play-circle" class="w-4 h-4 text-[#6fae2b]"></i>
                </div>
                <div class="text-2xl font-black text-zinc-950 mt-1 tabular-nums">{{ number_format($aSum['total_previews']) }}</div>
                <p class="text-[11px] text-zinc-500 mt-0.5">{{ __('Interés en demos:') }} <strong class="text-zinc-800">{{ $aSum['avg_preview_rate'] }}%</strong></p>
            </div>
            <div class="bg-white rounded-3xl p-5 border border-zinc-200/80">
                <div class="flex items-center justify-between text-zinc-400 text-[11px] font-bold uppercase tracking-wider">
                    <span>{{ __('Ventas Totales') }}</span>
                    <i data-lucide="shopping-bag" class="w-4 h-4 text-emerald-600"></i>
                </div>
                <div class="text-2xl font-black text-zinc-950 mt-1 tabular-nums">{{ number_format($aSum['total_sales']) }}</div>
                <p class="text-[11px] text-zinc-500 mt-0.5">{{ __('Packs e ítems vendidos') }}</p>
            </div>
            <div class="bg-white rounded-3xl p-5 border border-zinc-200/80">
                <div class="flex items-center justify-between text-zinc-400 text-[11px] font-bold uppercase tracking-wider">
                    <span>{{ __('Tasa de Conversión') }}</span>
                    <i data-lucide="trending-up" class="w-4 h-4 text-[#6fae2b]"></i>
                </div>
                <div class="text-2xl font-black text-[#6fae2b] mt-1 tabular-nums">{{ $aSum['avg_conversion_rate'] }}%</div>
                <p class="text-[11px] text-zinc-500 mt-0.5">{{ __('Ventas sobre visitas') }}</p>
            </div>
        </div>
    @endif

    <!-- Filtros de Estado -->
    <div class="flex items-center gap-2 flex-wrap">
        <a 
            href="{{ route('creator.libraries') }}" 
            class="px-4 py-2 rounded-full text-xs font-bold transition-all {{ !request('status') ? 'bg-zinc-900 text-white ' : 'bg-white text-zinc-700 border border-zinc-200 hover:border-zinc-400' }}"
        >
            Todas
        </a>
        <a 
            href="{{ route('creator.libraries', ['status' => 'published']) }}" 
            class="px-4 py-2 rounded-full text-xs font-bold transition-all {{ request('status') === 'published' ? 'bg-[#8be836] text-zinc-950 ' : 'bg-white text-zinc-700 border border-zinc-200 hover:border-zinc-400' }}"
        >
            Publicadas
        </a>
        <a 
            href="{{ route('creator.libraries', ['status' => 'hidden']) }}" 
            class="px-4 py-2 rounded-full text-xs font-bold transition-all {{ request('status') === 'hidden' ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-white text-zinc-700 border border-zinc-200 hover:border-zinc-400' }}"
        >
            Ocultas
        </a>
        <a 
            href="{{ route('creator.libraries', ['status' => 'blocked']) }}" 
            class="px-4 py-2 rounded-full text-xs font-bold transition-all {{ request('status') === 'blocked' ? 'bg-red-100 text-red-900 border border-red-300' : 'bg-white text-zinc-700 border border-zinc-200 hover:border-zinc-400' }}"
        >
            Bloqueadas por Moderación
        </a>
    </div>

    <!-- Listado de Librerías -->
    @if($products->count() > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @foreach($products as $product)
                <div class="bg-white rounded-[28px] p-5 border border-zinc-200/80 space-y-4 transition-all">
                    
                    <div class="flex items-start gap-4">
                        <!-- Portada con Preview Rápido -->
                        @php
                            $creatorPreviewType = $product->quick_preview_type;
                            $creatorPreviewUrl = $product->quick_preview_url;
                        @endphp
                        <div class="w-20 h-20 rounded-2xl overflow-hidden bg-black flex-shrink-0 border border-zinc-100 relative group/thumb">
                            <img src="{{ $product->cover_url }}" alt="{{ $product->title }}" class="w-full h-full object-cover">
                            @if($creatorPreviewType && $creatorPreviewUrl)
                                <button
                                    type="button"
                                    onclick='window.openMediaPreview({!! \App\Support\MediaPreview::jsonPayload($creatorPreviewUrl, $creatorPreviewType, $product->title, $product->category->name ?? "Mi Librería", $product->cover_url, route("marketplace.show", $product)) !!})'
                                    class="absolute inset-0 bg-black/55 text-white flex items-center justify-center opacity-100 md:opacity-0 group-hover/thumb:opacity-100 transition-opacity cursor-pointer"
                                    title="{{ \App\Support\MediaPreview::label($creatorPreviewType) }}"
                                >
                                    @if($creatorPreviewType === 'image')
                                        <i data-lucide="maximize-2" class="w-4 h-4 text-[#8be836]"></i>
                                    @else
                                        <i data-lucide="play" class="w-4 h-4 fill-current text-[#8be836]"></i>
                                    @endif
                                </button>
                            @endif
                        </div>

                        <!-- Datos Principales -->
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-1 flex-wrap">
                                @if($product->isBlocked())
                                    <span class="px-2.5 py-0.5 rounded-full bg-red-100 text-red-700 text-[10px] font-black uppercase tracking-wider border border-red-200">
                                        Bloqueado
                                    </span>
                                @elseif($product->isHidden())
                                    <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold border border-amber-200">
                                        Oculto
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold border border-emerald-200">
                                        Público
                                    </span>
                                @endif

                                <span class="text-[11px] font-bold text-zinc-400 uppercase tracking-wider">
                                    {{ $product->category->name }}
                                </span>
                            </div>

                            <h3 class="text-base font-extrabold text-zinc-950 truncate">
                                {{ $product->title }}
                            </h3>

                            <div class="flex items-center gap-3 text-xs text-zinc-500 font-medium mt-1">
                                <span>Pack: <strong class="text-zinc-900">${{ number_format($product->price, 2) }}</strong></span>
                                <span>•</span>
                                <span>{{ $product->items->count() }} ítems</span>
                                <span>•</span>
                                <span>{{ $product->sales_count }} ventas</span>
                            </div>
                        </div>
                    </div>

                    @php
                        $pStats = $libraryAnalytics['by_product'][$product->id] ?? ['views' => 0, 'previews' => 0, 'sales' => $product->sales_count, 'preview_rate' => 0, 'conversion_rate' => 0];
                    @endphp
                    <div class="grid grid-cols-4 gap-2 p-3 rounded-2xl bg-zinc-50 border border-zinc-200/70 text-center">
                        <div>
                            <span class="text-[10px] font-bold uppercase text-zinc-400 block">{{ __('Vistas') }}</span>
                            <span class="text-sm font-black text-zinc-950 tabular-nums">{{ number_format($pStats['views']) }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase text-zinc-400 block">{{ __('Previews') }}</span>
                            <span class="text-sm font-black text-zinc-950 tabular-nums">{{ number_format($pStats['previews']) }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase text-zinc-400 block">{{ __('Ventas') }}</span>
                            <span class="text-sm font-black text-zinc-950 tabular-nums">{{ number_format($pStats['sales']) }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase text-zinc-400 block">{{ __('Conversión') }}</span>
                            <span class="text-sm font-black tabular-nums {{ $pStats['conversion_rate'] >= 5 ? 'text-emerald-600' : ($pStats['conversion_rate'] > 0 ? 'text-[#6fae2b]' : 'text-zinc-500') }}">{{ $pStats['conversion_rate'] }}%</span>
                        </div>
                    </div>

                    @if($product->isBlocked() && $product->moderation_reason)
                        <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-[11px]">
                            <strong>Motivo del Bloqueo:</strong> {{ $product->moderation_reason }}
                            {{-- Reclamaciones y apelaciones (Deshabilitado temporalmente)
                            <div class="mt-1">
                                <a href="{{ route('creator.claims') }}" class="underline font-bold text-red-800">Ver reclamación y enviar apelación →</a>
                            </div>
                            --}}
                        </div>
                    @endif

                    <!-- Barra de Acciones del Creador -->
                    <div class="pt-2 border-t border-zinc-100 flex items-center justify-between gap-2 flex-wrap text-xs">
                        <div class="flex items-center gap-2">
                            <!-- Gestionar Ítems -->
                            <a 
                                href="{{ route('products.items.manage', $product) }}" 
                                class="px-3.5 py-1.5 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black transition-all"
                            >
                                Gestionar Ítems ({{ $product->items->count() }})
                            </a>

                            <!-- Ver en Tienda -->
                            <a 
                                href="{{ route('marketplace.show', $product) }}" 
                                class="px-3 py-1.5 rounded-full bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-bold transition-all inline-flex items-center gap-1"
                            >
                                <span>Ver en Tienda</span>
                                <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                            </a>
                        </div>

                        <!-- Alternar Visibilidad, Editar y Eliminar -->
                        @if(!$product->isBlocked())
                            <div class="flex items-center gap-2 flex-wrap">
                                <a
                                    href="{{ route('products.edit', $product) }}"
                                    class="text-xs font-bold px-2.5 py-1 rounded-full bg-zinc-100 hover:bg-zinc-200 text-zinc-700 inline-flex items-center gap-1"
                                    title="{{ __('Editar librería') }}"
                                >
                                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                    <span>{{ __('Editar') }}</span>
                                </a>

                                <form action="{{ route('creator.libraries.visibility', $product) }}" method="POST">
                                    @csrf
                                    <button 
                                        type="submit" 
                                        class="text-xs font-semibold px-2 py-1 text-zinc-500 hover:text-zinc-900 cursor-pointer inline-flex items-center gap-1.5"
                                        title="{{ __('Pausar o reanudar visibilidad en marketplace') }}"
                                    >
                                        @if($product->isHidden())
                                            <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                            <span>{{ __('Publicar') }}</span>
                                        @else
                                            <i data-lucide="eye-off" class="w-3.5 h-3.5"></i>
                                            <span>{{ __('Ocultar') }}</span>
                                        @endif
                                    </button>
                                </form>

                                <form action="{{ route('products.destroy', $product) }}" method="POST" onsubmit="return confirm('{{ __('¿Seguro que deseas eliminar esta librería?') }}');">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="text-xs font-semibold px-2 py-1 text-rose-500 hover:text-rose-700 cursor-pointer inline-flex items-center gap-1"
                                        title="{{ __('Eliminar librería') }}"
                                    >
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        <span>{{ __('Eliminar') }}</span>
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>

                </div>
            @endforeach
        </div>

        <div class="pt-4">
            {{ $products->links() }}
        </div>
    @else
        <div class="bg-white rounded-[32px] p-16 text-center border border-zinc-200/80 space-y-4">
            <div class="w-16 h-16 rounded-full bg-zinc-100 flex items-center justify-center mx-auto text-zinc-400">
                <i data-lucide="package" class="w-7 h-7"></i>
            </div>
            <h3 class="text-lg font-black text-zinc-900">No tienes librerías registradas en este estado</h3>
            <p class="text-xs text-zinc-500 max-w-sm mx-auto">
                Sube tu primera colección digital y comienza a vender tanto el pack completo como cada uno de sus ítems por separado.
            </p>
            <div class="pt-2">
                <a href="{{ route('products.create') }}" class="inline-flex px-6 py-3 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs ">
                    + Subir Primera Librería
                </a>
            </div>
        </div>
    @endif

</div>
@endsection
