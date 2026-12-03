@extends('layouts.edenti')

@section('content')
<div class="bg-white rounded-[32px] p-6 md:p-10 border border-zinc-200/80 max-w-5xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-black text-zinc-950 tracking-tight">Mis Librerías en Venta</h1>
            <p class="text-xs text-zinc-500 mt-1">Administra tus librerías y los ítems que las componen.</p>
        </div>

        <a href="{{ route('products.create') }}" class="px-5 py-2.5 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs transition-all cursor-pointer">
            + Publicar Nueva Librería
        </a>
    </div>

    @if(session('status'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
            {{ session('status') }}
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs font-bold">
            {{ session('error') }}
        </div>
    @endif

    @if($products->count() > 0)
        <div class="space-y-3">
            @foreach($products as $product)
                <div class="p-4 md:p-5 rounded-2xl border {{ $product->isBlocked() ? 'border-red-200 bg-red-50/50' : 'border-zinc-200/80 bg-zinc-50' }} flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5 min-w-0">
                        <div class="w-14 h-14 rounded-xl overflow-hidden bg-black flex-shrink-0 border border-zinc-200">
                            <img src="{{ $product->cover_url }}" alt="{{ $product->title }}" class="w-full h-full object-cover">
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="font-bold text-sm text-zinc-900 truncate">{{ $product->title }}</h3>
                                
                                @if($product->isBlocked())
                                    <span class="badge badge-error badge-sm text-[10px] font-black uppercase text-white">Bloqueado por Moderación</span>
                                @elseif($product->isHidden())
                                    <span class="badge badge-warning badge-sm text-[10px] font-bold">Oculto</span>
                                @else
                                    <span class="badge badge-success badge-sm text-[10px] font-bold text-white">Publicado</span>
                                @endif
                            </div>
                            
                            <span class="text-xs text-zinc-500 block mt-0.5">
                                {{ $product->category->name }} • {{ $product->items->count() }} ítems cargados • {{ $product->sales_count }} ventas
                            </span>

                            @if($product->isBlocked() && $product->moderation_reason)
                                <p class="text-[11px] text-red-700 font-semibold mt-1">
                                    Motivo del bloqueo: {{ $product->moderation_reason }}
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-3 flex-shrink-0 w-full md:w-auto justify-end">
                        <span class="font-black text-base text-zinc-950">${{ number_format($product->price, 2) }}</span>
                        
                        <a href="{{ route('products.items.manage', $product) }}" class="px-3.5 py-1.5 rounded-full bg-zinc-900 hover:bg-black text-white text-xs font-bold transition-colors">
                            Gestionar Ítems ({{ $product->items->count() }})
                        </a>

                        @if(!$product->isBlocked())
                            <a href="{{ route('marketplace.show', $product) }}" class="text-xs font-bold text-zinc-600 hover:text-black">
                                Ver Ficha →
                            </a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $products->links() }}
        </div>
    @else
        <div class="text-center py-16 space-y-4">
            <div class="w-16 h-16 rounded-full bg-zinc-100 flex items-center justify-center mx-auto text-zinc-500">
                <i data-lucide="package" class="w-7 h-7"></i>
            </div>
            <h2 class="text-lg font-bold text-zinc-800">No has publicado ninguna librería todavía</h2>
            <p class="text-xs text-zinc-500 max-w-sm mx-auto">
                Sube tu primer pack con stems, loops, plantillas o recursos digitales para empezar a vender.
            </p>
            <div class="pt-2">
                <a href="{{ route('products.create') }}" class="inline-flex px-6 py-2.5 rounded-full bg-[#8be836] text-zinc-950 font-black text-sm hover:bg-[#7bd12e]">
                    Publicar Mi Primera Librería
                </a>
            </div>
        </div>
    @endif
</div>
@endsection
