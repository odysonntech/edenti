@extends('layouts.edenti')

@section('content')
@php $currentUser = auth()->user(); @endphp
<div class="space-y-6">
    <div class="bg-white rounded-[32px] p-6 md:p-10 border border-zinc-200/80 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-3xl font-black text-zinc-950 tracking-tight">{{ __('Siguiendo') }}</h1>
                <p class="text-xs text-zinc-500 mt-1">
                    @if($selectedCreator)
                        {{ __('Mostrando solamente las librerías de :name.', ['name' => $selectedCreator->name]) }}
                    @else
                        {{ __('Últimas librerías publicadas por los creadores que sigues en edenti.') }}
                    @endif
                </p>
            </div>
            <span class="px-3.5 py-1.5 rounded-full bg-zinc-100 text-zinc-700 text-xs font-bold self-start sm:self-auto">
                {{ $followingIds->count() }} {{ __('creadores seguidos') }}
            </span>
        </div>

        <!-- Carrusel Horizontal de Creadores Seguidos (estilo avatares circulares) -->
        @if($followedCreators->isNotEmpty())
            <div class="pt-1 pb-2 border-y border-zinc-100">
                <x-following-creators-carousel
                    :creators="$followedCreators"
                    :selected-creator="$selectedCreator"
                    :show-all="true"
                />
            </div>
        @endif

        <!-- Barra compacta del creador seleccionado -->
        @if($selectedCreator)
            <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <img src="{{ $selectedCreator->avatar_url }}" alt="{{ $selectedCreator->name }}" class="w-11 h-11 rounded-full object-cover border border-zinc-200 flex-shrink-0">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <span class="text-sm font-black text-zinc-950 truncate">{{ $selectedCreator->name }}</span>
                            @if($selectedCreator->isVerified())
                                <x-verified-badge size="w-4 h-4" />
                            @endif
                        </div>
                        <p class="text-xs text-zinc-500 truncate">
                            {{ $selectedCreator->username ? '@'.$selectedCreator->username.' • ' : '' }}{{ $products->total() }} {{ $products->total() === 1 ? __('librería publicada') : __('librerías publicadas') }}
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2 flex-shrink-0">
                    <a href="{{ $selectedCreator->profile_url }}" class="px-3.5 py-1.5 rounded-full bg-white border border-zinc-200 hover:border-zinc-400 text-zinc-800 text-xs font-bold transition-colors">
                        {{ __('Ver perfil') }}
                    </a>
                    <a href="{{ route('marketplace.following') }}" class="px-3.5 py-1.5 rounded-full bg-zinc-900 hover:bg-black text-white text-xs font-bold inline-flex items-center gap-1 transition-colors">
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        <span>{{ __('Ver todos') }}</span>
                    </a>
                </div>
            </div>
        @endif

        @if($products->isEmpty())
            <div class="py-14 text-center space-y-3">
                <i data-lucide="users" class="w-10 h-10 text-zinc-300 mx-auto"></i>
                <h2 class="text-base font-black text-zinc-800">
                    @if($selectedCreator)
                        {{ __(':name aún no tiene librerías publicadas', ['name' => $selectedCreator->name]) }}
                    @else
                        {{ __('Aún no hay publicaciones en tu feed') }}
                    @endif
                </h2>
                <p class="text-xs text-zinc-500 max-w-md mx-auto">
                    @if($selectedCreator)
                        {{ __('Cuando este creador publique nuevos recursos aparecerán aquí. Puedes volver a ver todos tus seguidos.') }}
                    @else
                        {{ __('Sigue a tus creadores favoritos para ver aquí todas sus nuevas librerías al instante.') }}
                    @endif
                </p>
                @if($selectedCreator)
                    <a href="{{ route('marketplace.following') }}" class="inline-flex px-5 py-2.5 rounded-full bg-[#8be836] text-zinc-950 font-black text-xs">
                        {{ __('Ver todos los seguidos') }}
                    </a>
                @else
                    <a href="{{ route('marketplace.index') }}" class="inline-flex px-5 py-2.5 rounded-full bg-[#8be836] text-zinc-950 font-black text-xs">
                        {{ __('Descubrir Catálogo') }}
                    </a>
                @endif
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach($products as $product)
                    @php
                        $cardPreviewType = $product->quick_preview_type;
                        $cardPreviewUrl = $product->quick_preview_url;
                        $cardDiscount = $product->getActiveDiscount($currentUser);
                        $cardFinalPrice = $cardDiscount ? (float) $cardDiscount['final_price'] : (float) $product->price;
                    @endphp
                    <div class="rounded-3xl border border-zinc-200/80 hover:border-zinc-300 bg-zinc-50 overflow-hidden flex flex-col transition-all group">
                        <div
                            class="aspect-video bg-zinc-900 overflow-hidden relative group/card"
                            @if($cardPreviewType === 'video' && $cardPreviewUrl)
                                onmouseenter="window.playEdentiHoverVideo(this.querySelector('video'))"
                                onmouseleave="window.stopEdentiHoverVideo(this.querySelector('video'))"
                            @endif
                        >
                            <a href="{{ route('marketplace.show', $product) }}" class="block w-full h-full relative">
                                <img
                                    src="{{ $product->cover_url }}"
                                    alt="{{ $product->title }}"
                                    class="w-full h-full object-cover relative z-10 group-hover/card:scale-105 transition-transform duration-300"
                                    onerror="this.style.opacity='0';"
                                >
                                @if($cardPreviewType === 'video' && $cardPreviewUrl)
                                    <video
                                        src="{{ $cardPreviewUrl }}"
                                        poster="{{ $product->cover_url }}"
                                        muted
                                        loop
                                        playsinline
                                        preload="metadata"
                                        class="absolute inset-0 z-10 w-full h-full object-cover opacity-0 group-hover/card:opacity-100 transition-opacity duration-300"
                                    ></video>
                                @endif
                                <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-zinc-900/40 to-zinc-900/80 flex flex-col items-center justify-center p-4 text-center z-0">
                                    <div class="w-10 h-10 rounded-2xl bg-white/10 border border-white/10 text-[#8be836] flex items-center justify-center mb-2">
                                        <i data-lucide="layers" class="w-5 h-5"></i>
                                    </div>
                                    <span class="text-xs font-bold text-white/90 line-clamp-1 capitalize">{{ $product->title }}</span>
                                </div>
                                <span class="absolute top-3 left-3 z-20 px-2.5 py-1 rounded-full bg-black/65 backdrop-blur-md text-white text-[10px] font-bold border border-white/10 uppercase tracking-wider">
                                    {{ $product->type_label ?: ($product->category?->name ?? 'Recurso') }}
                                </span>
                                @if($product->items_count > 0)
                                    <span class="absolute top-3 right-3 z-20 px-2 py-0.5 rounded-full bg-[#8be836] text-[10px] font-black text-zinc-950">
                                        {{ $product->items_count }} {{ $product->items_count === 1 ? __('ítem') : __('ítems') }}
                                    </span>
                                @endif
                            </a>

                            @if($cardPreviewType && $cardPreviewUrl)
                                <button
                                    type="button"
                                    onclick='window.openMediaPreview({!! \App\Support\MediaPreview::jsonPayload($cardPreviewUrl, $cardPreviewType, $product->title, $product->user->name ?? "edenti", $product->cover_url, route("marketplace.show", $product)) !!})'
                                    class="absolute bottom-2.5 right-2.5 z-20 inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-black/80 hover:bg-black text-white text-[10px] font-black border border-white/15 cursor-pointer transition-transform hover:scale-105"
                                    title="{{ \App\Support\MediaPreview::label($cardPreviewType) }}"
                                >
                                    @if($cardPreviewType === 'video')
                                        <i data-lucide="play" class="w-3 h-3 text-[#8be836] fill-[#8be836]"></i>
                                        <span>Video</span>
                                    @elseif($cardPreviewType === 'audio')
                                        <i data-lucide="play" class="w-3 h-3 text-[#8be836] fill-[#8be836]"></i>
                                        <span>Audio</span>
                                    @else
                                        <i data-lucide="maximize-2" class="w-3 h-3 text-[#8be836]"></i>
                                        <span>Preview</span>
                                    @endif
                                </button>
                            @endif
                        </div>

                        <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                            <div>
                                <a href="{{ route('marketplace.show', $product) }}" class="font-black text-sm text-zinc-950 hover:underline line-clamp-1 capitalize">{{ $product->title }}</a>
                                @if($product->user)
                                    <div class="flex items-center gap-2 mt-1.5">
                                        <a href="{{ $product->user->profile_url }}" class="flex items-center gap-1.5 min-w-0 text-xs text-zinc-500 hover:text-zinc-900 font-semibold transition-colors">
                                            <img src="{{ $product->user->avatar_url }}" alt="{{ $product->user->name }}" class="w-5 h-5 rounded-full object-cover border border-zinc-200 flex-shrink-0">
                                            <span class="truncate">{{ $product->user->name }}</span>
                                            @if($product->user->isVerified())
                                                <x-verified-badge size="w-3.5 h-3.5" />
                                            @endif
                                        </a>
                                    </div>
                                @endif
                            </div>
                            <div class="flex items-center justify-between gap-2 pt-3 border-t border-zinc-200/60">
                                <div class="flex items-baseline gap-1.5">
                                    <span class="text-sm font-black text-zinc-950">${{ number_format($cardFinalPrice, 2) }}</span>
                                    @if($cardDiscount)
                                        <span class="text-[11px] font-semibold text-zinc-400 line-through">${{ number_format($product->price, 2) }}</span>
                                        <span class="px-1.5 py-0.5 rounded-full bg-[#8be836] text-zinc-950 text-[9px] font-black">{{ $cardDiscount['badge'] }}</span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <x-like-button :url="route('products.like', $product)" :liked="$product->isLikedBy($currentUser)" :count="$product->likes_count" size="sm" />
                                    <x-save-button :product-id="$product->id" :url="route('products.save', $product)" :saved="$product->isSavedBy($currentUser)" :count="$product->saves_count" size="sm" />
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div>{{ $products->links() }}</div>
        @endif
    </div>

    @if($suggestedCreators->isNotEmpty())
        <div class="bg-white rounded-[32px] p-6 md:p-8 border border-zinc-200/80 space-y-4">
            <h2 class="text-lg font-black text-zinc-950">{{ __('Creadores recomendados') }}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($suggestedCreators as $creator)
                    <a href="{{ $creator->profile_url }}" class="p-4 rounded-2xl border border-zinc-200/80 bg-zinc-50 hover:bg-zinc-100/80 transition-colors flex items-center gap-3">
                        <img src="{{ $creator->avatar_url }}" alt="{{ $creator->name }}" class="w-12 h-12 rounded-full object-cover border border-zinc-200">
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-black text-zinc-950 truncate">{{ $creator->name }}</p>
                            <p class="text-xs text-zinc-500 truncate">{{ $creator->products_count }} {{ __('librerías') }} • {{ $creator->followers_count }} {{ __('seguidores') }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
