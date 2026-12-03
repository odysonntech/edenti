@extends('layouts.edenti')

@section('content')
@php $currentUser = auth()->user(); @endphp
<div class="bg-white rounded-[32px] p-6 md:p-10 border border-zinc-200/80 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-black text-zinc-950 tracking-tight">{{ __('Guardados y Me Gusta') }}</h1>
            <p class="text-xs text-zinc-500 mt-1">{{ __('Tus librerías guardadas para después y los recursos que te gustaron en edenti.') }}</p>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('saved.index', ['tab' => 'saved']) }}" class="px-4 py-2 rounded-full text-xs font-bold transition-all {{ $tab === 'saved' ? 'bg-[#8be836] text-zinc-950 font-black' : 'bg-zinc-100 text-zinc-700 hover:bg-zinc-200' }}">
                {{ __('Guardados (Librerías)') }} ({{ $savedProducts->total() }})
            </a>
            <a href="{{ route('saved.index', ['tab' => 'saved_items']) }}" class="px-4 py-2 rounded-full text-xs font-bold transition-all {{ $tab === 'saved_items' ? 'bg-[#8be836] text-zinc-950 font-black' : 'bg-zinc-100 text-zinc-700 hover:bg-zinc-200' }}">
                {{ __('Guardados (Ítems)') }} ({{ $savedItems->total() }})
            </a>
            <a href="{{ route('saved.index', ['tab' => 'liked']) }}" class="px-4 py-2 rounded-full text-xs font-bold transition-all {{ $tab === 'liked' ? 'bg-[#8be836] text-zinc-950 font-black' : 'bg-zinc-100 text-zinc-700 hover:bg-zinc-200' }}">
                {{ __('Me gusta (Librerías)') }} ({{ $likedProducts->total() }})
            </a>
            <a href="{{ route('saved.index', ['tab' => 'items']) }}" class="px-4 py-2 rounded-full text-xs font-bold transition-all {{ $tab === 'items' ? 'bg-[#8be836] text-zinc-950 font-black' : 'bg-zinc-100 text-zinc-700 hover:bg-zinc-200' }}">
                {{ __('Me gusta (Ítems)') }} ({{ $likedItems->total() }})
            </a>
        </div>
    </div>

    @if(in_array($tab, ['items', 'saved_items'], true))
        @php
            $isSavedItemsTab = $tab === 'saved_items';
            $itemCollection = $isSavedItemsTab ? $savedItems : $likedItems;
        @endphp
        @if($itemCollection->isEmpty())
            <div class="py-16 text-center space-y-3">
                <i data-lucide="{{ $isSavedItemsTab ? 'bookmark' : 'heart' }}" class="w-10 h-10 text-zinc-300 mx-auto"></i>
                <p class="text-sm font-bold text-zinc-700">
                    {{ $isSavedItemsTab ? __('Todavía no has guardado ningún ítem.') : __('Todavía no has dado me gusta a ningún ítem.') }}
                </p>
                <a href="{{ route('marketplace.index') }}" class="inline-flex px-5 py-2.5 rounded-full bg-[#8be836] text-zinc-950 font-black text-xs">
                    {{ __('Explorar Catálogo') }}
                </a>
            </div>
        @else
            <div class="space-y-3">
                @foreach($itemCollection as $item)
                    <div class="p-4 rounded-2xl border border-zinc-200/80 hover:border-zinc-300 bg-zinc-50 flex items-center justify-between gap-4 flex-wrap transition-all">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-12 h-12 rounded-xl overflow-hidden bg-zinc-900 border border-zinc-200 flex-shrink-0 relative flex items-center justify-center group/thumb">
                                <img src="{{ $item->product?->cover_url }}" alt="{{ $item->title }}" class="w-full h-full object-cover relative z-10" onerror="this.style.opacity='0';">
                                <i data-lucide="layers" class="w-4 h-4 text-[#8be836] absolute z-0"></i>
                                @if($item->preview_file_path && $item->preview_url)
                                    <button
                                        type="button"
                                        onclick='window.openMediaPreview({!! \App\Support\MediaPreview::jsonPayload($item->preview_url, $item->preview_type ?? "audio", $item->title, $item->product?->title ?? "edenti", $item->product?->cover_url ?? "", $item->product ? route("marketplace.show", $item->product) : "") !!})'
                                        class="absolute inset-0 z-20 bg-black/55 text-white flex items-center justify-center opacity-100 md:opacity-0 group-hover/thumb:opacity-100 transition-opacity cursor-pointer"
                                        title="{{ \App\Support\MediaPreview::label($item->preview_type ?? 'audio') }}"
                                    >
                                        <i data-lucide="{{ $item->preview_type === 'image' ? 'maximize-2' : 'play' }}" class="w-4 h-4 text-[#8be836] {{ $item->preview_type !== 'image' ? 'fill-current' : '' }}"></i>
                                    </button>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-sm font-black text-zinc-950 truncate">{{ $item->title }}</h3>
                                <p class="text-xs text-zinc-500 truncate">
                                    {{ $item->product?->title }}
                                    @if($item->type_label)
                                        • {{ $item->type_label }}
                                    @endif
                                    • <span class="font-bold text-zinc-700">${{ number_format($item->getFinalPrice($currentUser), 2) }}</span>
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-like-button :url="route('items.like', $item)" :liked="$item->isLikedBy($currentUser)" :count="$item->likes_count" size="sm" />
                            <x-save-button :item-id="$item->id" :url="route('items.save', $item)" :saved="$item->isSavedBy($currentUser)" :count="$item->saves_count" size="sm" />
                            @if($item->product)
                                <a href="{{ route('marketplace.show', $item->product) }}" class="px-4 py-1.5 rounded-full bg-zinc-900 text-white text-xs font-bold hover:bg-black transition-colors">
                                    {{ __('Ver Librería') }}
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            <div>{{ $itemCollection->links() }}</div>
        @endif
    @else
        @php $collection = $tab === 'liked' ? $likedProducts : $savedProducts; @endphp
        @if($collection->isEmpty())
            <div class="py-16 text-center space-y-3">
                <i data-lucide="{{ $tab === 'liked' ? 'heart' : 'bookmark' }}" class="w-10 h-10 text-zinc-300 mx-auto"></i>
                <p class="text-sm font-bold text-zinc-700">
                    {{ $tab === 'liked' ? __('Todavía no has marcado librerías con me gusta.') : __('No tienes librerías guardadas todavía.') }}
                </p>
                <a href="{{ route('marketplace.index') }}" class="inline-flex px-5 py-2.5 rounded-full bg-[#8be836] text-zinc-950 font-black text-xs">
                    {{ __('Explorar Catálogo') }}
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach($collection as $product)
                    <div class="rounded-3xl border border-zinc-200/80 hover:border-zinc-300 bg-zinc-50 overflow-hidden flex flex-col transition-all group">
                        <a href="{{ route('marketplace.show', $product) }}" class="aspect-video bg-zinc-900 overflow-hidden block relative">
                            <img src="{{ $product->cover_url }}" alt="{{ $product->title }}" class="w-full h-full object-cover relative z-10 group-hover:scale-105 transition-transform duration-300" onerror="this.style.opacity='0';">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-zinc-900/40 to-zinc-900/80 flex flex-col items-center justify-center p-4 text-center z-0">
                                <div class="w-10 h-10 rounded-2xl bg-white/10 border border-white/10 text-[#8be836] flex items-center justify-center mb-2">
                                    <i data-lucide="layers" class="w-5 h-5"></i>
                                </div>
                                <span class="text-xs font-bold text-white/90 line-clamp-1 capitalize">{{ $product->title }}</span>
                            </div>
                            <span class="absolute top-3 left-3 z-20 px-2.5 py-1 rounded-full bg-black/65 backdrop-blur-md text-white text-[10px] font-bold border border-white/10 uppercase tracking-wider">
                                {{ $product->type_label ?: ($product->category?->name ?? 'Recurso') }}
                            </span>
                        </a>
                        <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                            <div>
                                <a href="{{ route('marketplace.show', $product) }}" class="font-black text-sm text-zinc-950 hover:underline line-clamp-1 capitalize">{{ $product->title }}</a>
                                <p class="text-xs text-zinc-500 mt-0.5">{{ $product->user?->name }}</p>
                            </div>
                            <div class="flex items-center justify-between gap-2 pt-2 border-t border-zinc-200/60">
                                <span class="text-sm font-black text-zinc-950">${{ number_format($product->getFinalPrice($currentUser), 2) }}</span>
                                <div class="flex items-center gap-1.5">
                                    <x-like-button :url="route('products.like', $product)" :liked="$product->isLikedBy($currentUser)" :count="$product->likes_count" size="sm" />
                                    <x-save-button :product-id="$product->id" :url="route('products.save', $product)" :saved="$product->isSavedBy($currentUser)" :count="$product->saves_count" size="sm" />
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div>{{ $collection->links() }}</div>
        @endif
    @endif
</div>
@endsection
