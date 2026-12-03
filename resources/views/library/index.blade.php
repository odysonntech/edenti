@extends('layouts.edenti')

@section('content')
<div class="bg-white rounded-3xl p-6 md:p-10 border border-zinc-200/80 max-w-5xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-8">
        <div>
            <h1 class="text-3xl font-black text-zinc-950 tracking-tight">{{ __('Mi Librería') }}</h1>
            <p class="text-xs text-zinc-500 mt-1">{{ __('Recursos digitales que has adquirido con acceso ilimitado para descarga.') }}</p>
        </div>

        <a href="{{ route('home') }}" class="text-xs font-bold text-zinc-600 hover:text-zinc-950 self-start sm:self-auto">
            {{ __('Explorar más recursos →') }}
        </a>
    </div>

    @if($purchases->count() > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($purchases as $purchase)
                @php
                    $product = $purchase->product;
                    $purchasedItem = $purchase->product_item_id ? $purchase->productItem : null;
                    $libPreviewUrl = $purchasedItem?->preview_url ?: $product?->quick_preview_url;
                    $libPreviewType = $purchasedItem?->preview_type ?: $product?->quick_preview_type;
                    $libPreviewTitle = $purchasedItem ? $purchasedItem->title : ($product?->title ?? __('Recurso'));
                @endphp
                <div class="p-5 rounded-3xl border border-zinc-200/80 bg-zinc-50 flex flex-col justify-between gap-4 transition-all">
                    <!-- Fila superior: Portada + Metadatos completos -->
                    <div class="flex items-start gap-3.5 min-w-0">
                        <div class="w-16 h-16 rounded-2xl overflow-hidden bg-black flex-shrink-0 border border-zinc-200/80 relative group/thumb">
                            <img src="{{ $product?->cover_url }}" alt="{{ $libPreviewTitle }}" class="w-full h-full object-cover">
                            @if($libPreviewUrl && $libPreviewType && $product)
                                <button
                                    type="button"
                                    onclick='window.openMediaPreview({!! \App\Support\MediaPreview::jsonPayload($libPreviewUrl, $libPreviewType, $libPreviewTitle, $product->user->name ?? "edenti", $product->cover_url, route("marketplace.show", $product)) !!})'
                                    class="absolute inset-0 bg-black/55 text-white flex items-center justify-center opacity-100 md:opacity-0 group-hover/thumb:opacity-100 transition-opacity cursor-pointer"
                                    title="{{ \App\Support\MediaPreview::label($libPreviewType) }}"
                                >
                                    @if($libPreviewType === 'image')
                                        <i data-lucide="maximize-2" class="w-4 h-4 text-[#8be836]"></i>
                                    @else
                                        <i data-lucide="play" class="w-4 h-4 fill-current text-[#8be836]"></i>
                                    @endif
                                </button>
                            @endif
                        </div>

                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex items-center gap-1.5 flex-wrap text-[10px] font-bold uppercase tracking-wider text-zinc-400">
                                @if($purchasedItem)
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 font-black">{{ __('Ítem Individual') }}</span>
                                    <span>{{ $purchasedItem->type_label }}</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-zinc-200/80 text-zinc-700 font-black">{{ __('Pack Completo') }}</span>
                                    @if($product?->type_label)
                                        <span>{{ $product->type_label }}</span>
                                    @endif
                                @endif
                                <span>•</span>
                                <span>{{ $purchase->created_at->format('d/m/Y') }}</span>
                            </div>

                            <h3 class="font-black text-sm text-zinc-950 truncate" title="{{ $libPreviewTitle }}">
                                @if($purchasedItem)
                                    {{ $purchasedItem->title }}
                                    @if($product)
                                        <span class="text-xs text-zinc-400 font-medium">({{ $product->title }})</span>
                                    @endif
                                @else
                                    {{ $product?->title ?? __('Librería') }}
                                @endif
                            </h3>

                            @if($product?->user)
                                <div class="flex items-center gap-1.5 text-xs text-zinc-500 font-medium truncate">
                                    <img src="{{ $product->user->avatar_url }}" alt="{{ $product->user->name }}" class="w-4 h-4 rounded-full object-cover flex-shrink-0">
                                    <span class="truncate">{{ __('Por:') }} <strong class="text-zinc-700">{{ $product->user->name }}</strong></span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Fila inferior: Acciones bien distribuidas -->
                    <div class="pt-3 border-t border-zinc-200/70 flex items-center justify-between gap-2 flex-wrap">
                        <div>
                            @if($purchasedItem && !$purchasedItem->isBlocked())
                                <a href="{{ route('purchase.download-item', $purchasedItem) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs transition-transform hover:scale-[1.02]">
                                    <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                    <span>{{ __('Descargar Ítem') }}</span>
                                </a>
                            @elseif(!$purchase->product_item_id && $product && !$product->isBlocked())
                                <a href="{{ route('purchase.download', $product) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs transition-transform hover:scale-[1.02]">
                                    <i data-lucide="archive" class="w-3.5 h-3.5"></i>
                                    <span>{{ __('Descargar ZIP') }}</span>
                                </a>
                            @endif
                        </div>

                        <div class="flex items-center gap-2">
                            <a href="{{ route('library.receipt', $purchase) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-white border border-zinc-200 hover:border-zinc-400 text-zinc-700 font-bold text-xs transition-colors" title="{{ __('Ver comprobante y certificado de licencia') }}">
                                <i data-lucide="file-check-2" class="w-3.5 h-3.5"></i>
                                <span>{{ __('Licencia') }}</span>
                            </a>
                            @if($product && !$product->trashed())
                                <a
                                    href="{{ route('marketplace.show', $product) }}"
                                    class="tooltip tooltip-top w-8 h-8 rounded-full bg-zinc-900 hover:bg-black text-white inline-flex items-center justify-center flex-shrink-0 transition-all hover:scale-105"
                                    data-tip="{{ __('Ver Pack') }}"
                                    aria-label="{{ __('Ver Pack') }}"
                                >
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $purchases->links() }}
        </div>
    @else
        <div class="text-center py-16 space-y-4">
            <div class="w-16 h-16 rounded-full bg-zinc-100 flex items-center justify-center mx-auto text-zinc-500">
                <i data-lucide="package" class="w-7 h-7"></i>
            </div>
            <h2 class="text-lg font-bold text-zinc-800">{{ __('Aún no has comprado ningún recurso') }}</h2>
            <p class="text-xs text-zinc-500 max-w-sm mx-auto">
                {{ __('Explora el catálogo de música, samples, imágenes y packs para comenzar tu colección.') }}
            </p>
            <div class="pt-2">
                <a href="{{ route('home') }}" class="inline-flex px-6 py-2.5 rounded-full bg-[#8be836] text-zinc-950 font-bold text-sm hover:bg-[#7bd12e]">
                    {{ __('Ir al Marketplace') }}
                </a>
            </div>
        </div>
    @endif
</div>
@endsection
