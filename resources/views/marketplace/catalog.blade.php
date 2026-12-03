@extends('layouts.edenti')

@section('content')
@php
    $currentUser = auth()->user();
    $baseRoute = $activeCategorySlug === 'all'
        ? route('marketplace.index')
        : route('marketplace.category', $activeCategorySlug);
    $hasActiveFilters = $search !== '' || ($subcategorySlug && $subcategorySlug !== 'all') || $priceRange !== 'all' || $sort !== 'latest';
@endphp

<div
    x-data="{
        showModal: false,
        productTitle: '',
        productPrice: 0,
        discountAmount: 0,
        discountLabel: '',
        buyActionUrl: '',
        userBalance: {{ $currentUser ? (float) $currentUser->getWallet()->balance : 0 }},
        openBuyModal(title, price, discountAmount, discountLabel, url) {
            this.productTitle = title;
            this.productPrice = parseFloat(price);
            this.discountAmount = parseFloat(discountAmount || 0);
            this.discountLabel = discountLabel || '';
            this.buyActionUrl = url;
            this.showModal = true;
        },
        get finalPrice() {
            return Math.max(0, this.productPrice - this.discountAmount);
        }
    }"
    class="space-y-6 pb-10"
>

    <!-- Cabecera de Sección -->
    <div class="bg-white rounded-[32px] p-6 md:p-8 border border-zinc-200/80 space-y-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#8be836]/25 border border-[#8be836]/40 text-zinc-900 text-[11px] font-black uppercase tracking-wider">
                    <i data-lucide="{{ $sectionMeta['icon'] }}" class="w-3.5 h-3.5"></i>
                    <span>{{ $sectionMeta['badge'] }}</span>
                </span>
                <h1 class="text-3xl md:text-4xl font-black text-zinc-950 tracking-tight">
                    {{ $sectionMeta['title'] }}
                </h1>
                <p class="text-xs md:text-sm text-zinc-500 max-w-2xl">
                    {{ $sectionMeta['subtitle'] }}
                </p>
            </div>

            <div class="flex items-center gap-2.5 flex-shrink-0">
                <span class="px-4 py-2 rounded-full bg-zinc-100 text-zinc-700 text-xs font-bold">
                    {{ $products->total() }} {{ $products->total() === 1 ? __('librería') : __('librerías') }}
                </span>
                @auth
                    <a href="{{ route('products.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 text-xs font-black transition-colors">
                        <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                        <span>{{ __('Subir Recurso') }}</span>
                    </a>
                @endauth
            </div>
        </div>

        <!-- Barra de Filtros -->
        <form method="GET" action="{{ $baseRoute }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 pt-4 border-t border-zinc-100">
            @if($subcategorySlug && $subcategorySlug !== 'all')
                <input type="hidden" name="subcategory" value="{{ $subcategorySlug }}">
            @endif

            <div class="md:col-span-5 relative">
                <i data-lucide="search" class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 pointer-events-none"></i>
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="{{ __('Buscar dentro de :section...', ['section' => $sectionMeta['title']]) }}"
                    class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-2.5 pl-10 pr-4 text-xs font-semibold focus:outline-none focus:bg-white focus:border-zinc-950 transition-all"
                >
            </div>

            <div class="md:col-span-3">
                <select name="price_range" onchange="this.form.submit()" class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-2.5 px-3.5 text-xs font-bold text-zinc-800 focus:outline-none cursor-pointer">
                    <option value="all" {{ $priceRange === 'all' ? 'selected' : '' }}>{{ __('Cualquier precio') }}</option>
                    <option value="free" {{ $priceRange === 'free' ? 'selected' : '' }}>{{ __('Gratis ($0)') }}</option>
                    <option value="under_20" {{ $priceRange === 'under_20' ? 'selected' : '' }}>{{ __('Menos de $20') }}</option>
                    <option value="20_to_50" {{ $priceRange === '20_to_50' ? 'selected' : '' }}>{{ __('De $20 a $50') }}</option>
                    <option value="over_50" {{ $priceRange === 'over_50' ? 'selected' : '' }}>{{ __('Más de $50') }}</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <select name="sort" onchange="this.form.submit()" class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-2.5 px-3.5 text-xs font-bold text-zinc-800 focus:outline-none cursor-pointer">
                    <option value="latest" {{ $sort === 'latest' ? 'selected' : '' }}>{{ __('Más recientes') }}</option>
                    <option value="popular" {{ $sort === 'popular' ? 'selected' : '' }}>{{ __('Más vendidos') }}</option>
                    <option value="most_liked" {{ $sort === 'most_liked' ? 'selected' : '' }}>{{ __('Más gustados') }}</option>
                    <option value="price_asc" {{ $sort === 'price_asc' ? 'selected' : '' }}>{{ __('Menor precio') }}</option>
                    <option value="price_desc" {{ $sort === 'price_desc' ? 'selected' : '' }}>{{ __('Mayor precio') }}</option>
                </select>
            </div>

            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 py-2.5 px-4 rounded-2xl bg-zinc-950 hover:bg-black text-white text-xs font-bold transition-colors cursor-pointer">
                    {{ __('Filtrar') }}
                </button>
                @if($hasActiveFilters)
                    <a href="{{ $baseRoute }}" title="{{ __('Limpiar filtros') }}" class="py-2.5 px-3 rounded-2xl bg-zinc-100 hover:bg-zinc-200 text-zinc-600 inline-flex items-center justify-center">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </a>
                @endif
            </div>
        </form>

        <!-- Píldoras de Categoría (en All) o Subcategorías (en Sounds / Image / Videos) con Swiper -->
        @if($activeCategorySlug === 'all')
            <x-pill-swiper>
                <div class="swiper-slide">
                    <a
                        href="{{ route('marketplace.index') }}"
                        data-active-pill="true"
                        class="inline-flex items-center px-4 py-1.5 rounded-full text-xs font-black whitespace-nowrap bg-[#8be836] text-zinc-950"
                    >
                        {{ __('Todas') }} ({{ $products->total() }})
                    </a>
                </div>
                @foreach($categories as $cat)
                    <div class="swiper-slide">
                        <a
                            href="{{ route('marketplace.category', $cat->slug) }}"
                            class="inline-flex items-center px-4 py-1.5 rounded-full text-xs font-bold whitespace-nowrap bg-zinc-100 hover:bg-zinc-200 text-zinc-700 transition-colors"
                        >
                            {{ $cat->name }} ({{ $cat->products_count }})
                        </a>
                    </div>
                @endforeach
            </x-pill-swiper>
        @elseif($subcategories->isNotEmpty())
            <x-pill-swiper>
                <div class="swiper-slide">
                    <a
                        href="{{ $baseRoute }}"
                        @if(!$subcategorySlug || $subcategorySlug === 'all') data-active-pill="true" @endif
                        class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition-colors {{ !$subcategorySlug || $subcategorySlug === 'all' ? 'bg-zinc-950 text-white' : 'bg-zinc-100 hover:bg-zinc-200 text-zinc-700' }}"
                    >
                        {{ __('Todas las subcategorías') }}
                    </a>
                </div>
                @foreach($subcategories as $sub)
                    <div class="swiper-slide">
                        <a
                            href="{{ $baseRoute }}?{{ http_build_query(array_filter(['subcategory' => $sub->slug, 'q' => $search, 'price_range' => $priceRange !== 'all' ? $priceRange : null, 'sort' => $sort !== 'latest' ? $sort : null])) }}"
                            @if($subcategorySlug === $sub->slug) data-active-pill="true" @endif
                            class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition-colors {{ $subcategorySlug === $sub->slug ? 'bg-[#8be836] text-zinc-950 font-black' : 'bg-zinc-100 hover:bg-zinc-200 text-zinc-700' }}"
                        >
                            {{ $sub->name }}
                        </a>
                    </div>
                @endforeach
            </x-pill-swiper>
        @endif
    </div>

    <!-- CONTENIDO ADAPTADO A CADA PESTAÑA -->
    @if($products->isEmpty())
        <div class="bg-white rounded-[32px] p-12 md:p-16 border border-zinc-200/80 text-center space-y-4">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-zinc-100 text-zinc-400 flex items-center justify-center">
                <i data-lucide="{{ $sectionMeta['icon'] }}" class="w-8 h-8"></i>
            </div>
            <div>
                <h2 class="text-lg font-black text-zinc-900">{{ $sectionMeta['empty_title'] }}</h2>
                <p class="text-xs text-zinc-500 mt-1 max-w-md mx-auto">
                    @if($hasActiveFilters)
                        Intenta ajustar la búsqueda o quitar algunos filtros para ver más resultados.
                    @else
                        Sé el primero en publicar una librería en esta sección y llega a toda la comunidad de edenti.
                    @endif
                </p>
            </div>
            <div class="flex items-center justify-center gap-3 pt-2">
                @if($hasActiveFilters)
                    <a href="{{ $baseRoute }}" class="px-5 py-2.5 rounded-full bg-zinc-900 hover:bg-black text-white text-xs font-bold transition-colors">
                        Limpiar filtros
                    </a>
                @endif
                @auth
                    <a href="{{ route('products.create') }}" class="px-5 py-2.5 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 text-xs font-black transition-colors">
                        + Subir Nueva Librería
                    </a>
                @endauth
            </div>
        </div>

    @elseif($sectionMeta['layout'] === 'audio')
        <!-- LAYOUT AUDIO (Sounds): Lista interactiva con preescucha y compra rápida -->
        <div class="bg-white rounded-[32px] p-6 md:p-8 border border-zinc-200/80 space-y-3">
            <div class="hidden md:grid grid-cols-12 text-xs font-bold text-zinc-400 px-4 py-2 border-b border-zinc-100 uppercase tracking-wider">
                <div class="col-span-1 text-center">#</div>
                <div class="col-span-4">Librería de Sonido</div>
                <div class="col-span-2 text-center">Categoría</div>
                <div class="col-span-1 text-center">Ítems</div>
                <div class="col-span-4 text-right pr-2">Acciones</div>
            </div>

            <div class="space-y-2">
                @foreach($products as $index => $sound)
                    @php
                        $rowNum = ($products->currentPage() - 1) * $products->perPage() + $index + 1;
                        $soundDiscount = $sound->getActiveDiscount($currentUser);
                        $soundFinalPrice = $soundDiscount ? (float) $soundDiscount['final_price'] : (float) $sound->price;
                    @endphp
                    <div class="grid grid-cols-1 md:grid-cols-12 items-center gap-3 px-4 py-3.5 rounded-2xl border border-zinc-100 hover:bg-zinc-50 transition-colors">
                        <div class="hidden md:block col-span-1 text-center font-black text-xs text-zinc-400">
                            {{ $rowNum }}
                        </div>

                        <div class="md:col-span-4 flex items-center gap-3 min-w-0">
                            <div class="w-12 h-12 rounded-xl overflow-hidden bg-zinc-900 flex-shrink-0 relative group/thumb flex items-center justify-center">
                                <img src="{{ $sound->cover_url }}" alt="{{ $sound->title }}" class="w-full h-full object-cover" onerror="this.style.opacity='0';">
                                @if($sound->preview_file_path && $sound->preview_url)
                                    <button
                                        type="button"
                                        onclick='window.openMediaPreview({!! \App\Support\MediaPreview::jsonPayload($sound->preview_url, $sound->preview_type ?? "audio", $sound->title, $sound->user->name ?? "edenti", $sound->cover_url, route("marketplace.show", $sound)) !!})'
                                        class="absolute inset-0 bg-black/55 text-white flex items-center justify-center opacity-100 md:opacity-0 group-hover/thumb:opacity-100 transition-opacity cursor-pointer"
                                        title="{{ \App\Support\MediaPreview::label($sound->preview_type ?? 'audio') }}"
                                    >
                                        <i data-lucide="play" class="w-4 h-4 fill-current"></i>
                                    </button>
                                @endif
                            </div>

                            <div class="min-w-0">
                                <a href="{{ route('marketplace.show', $sound) }}" class="font-extrabold text-sm text-zinc-950 capitalize hover:underline block truncate">
                                    {{ $sound->title }}
                                </a>
                                @if($sound->user)
                                    <a href="{{ $sound->user->profile_url }}" class="text-[11px] text-zinc-500 hover:underline inline-flex items-center gap-1">
                                        <span>{{ $sound->user->name }}</span>
                                        @if($sound->user->isVerified())
                                            <x-verified-badge size="w-3 h-3" />
                                        @endif
                                    </a>
                                @endif
                            </div>
                        </div>

                        <div class="md:col-span-2 flex md:justify-center">
                            <span class="px-2.5 py-1 rounded-full bg-zinc-100 text-zinc-700 text-[11px] font-bold">
                                {{ $sound->subcategory->name ?? $sound->type_label ?? $sound->category->name }}
                            </span>
                        </div>

                        <div class="hidden md:block md:col-span-1 text-center text-xs font-bold text-zinc-500">
                            {{ $sound->items_count }}
                        </div>

                        <div class="md:col-span-4 flex items-center justify-between md:justify-end gap-2.5">
                            <div class="flex items-center gap-2">
                                @if($sound->preview_file_path && $sound->preview_url)
                                    <button
                                        type="button"
                                        onclick='window.openMediaPreview({!! \App\Support\MediaPreview::jsonPayload($sound->preview_url, $sound->preview_type ?? "audio", $sound->title, $sound->user->name ?? "edenti", $sound->cover_url, route("marketplace.show", $sound)) !!})'
                                        class="p-2 rounded-full bg-zinc-100 hover:bg-zinc-200 text-zinc-800 inline-flex items-center justify-center cursor-pointer"
                                        title="{{ \App\Support\MediaPreview::label($sound->preview_type ?? 'audio') }}"
                                    >
                                        <i data-lucide="play" class="w-3.5 h-3.5 fill-current"></i>
                                    </button>
                                @endif

                                <x-like-button
                                    :url="route('products.like', $sound)"
                                    :liked="$sound->isLikedBy($currentUser)"
                                    :count="$sound->likes_count"
                                    size="sm"
                                />
                                <x-save-button
                                    :product-id="$sound->id"
                                    :url="route('products.save', $sound)"
                                    :saved="$sound->isSavedBy($currentUser)"
                                    :count="$sound->saves_count"
                                    size="sm"
                                />
                            </div>

                            <div class="flex items-center gap-2.5">
                                <div class="text-right">
                                    @if($soundDiscount)
                                        <span class="px-1.5 py-0.5 rounded-full bg-[#8be836] text-zinc-950 text-[9px] font-black">{{ $soundDiscount['badge'] }}</span>
                                        <span class="text-[11px] text-zinc-400 line-through ml-1">${{ number_format($sound->price, 0) }}</span>
                                    @endif
                                    <span class="font-black text-sm text-zinc-950 block">
                                        ${{ number_format($soundFinalPrice, $soundFinalPrice == floor($soundFinalPrice) ? 0 : 2) }}
                                    </span>
                                </div>

                                @auth
                                    @if(auth()->user()->hasPurchased($sound->id))
                                        <a href="{{ route('purchase.download', $sound) }}" class="px-3.5 py-2 rounded-full bg-zinc-900 text-white text-xs font-bold hover:bg-black">
                                            Descargar
                                        </a>
                                    @elseif(auth()->id() === $sound->user_id)
                                        <a href="{{ route('marketplace.show', $sound) }}" class="px-3.5 py-2 rounded-full bg-zinc-100 text-zinc-800 text-xs font-bold hover:bg-zinc-200">
                                            Ver
                                        </a>
                                    @else
                                        <button
                                            type="button"
                                            @click="openBuyModal({{ Js::from($sound->title) }}, {{ (float) $sound->price }}, {{ $soundDiscount ? (float) $soundDiscount['amount'] : 0 }}, {{ Js::from($soundDiscount['label'] ?? '') }}, '{{ route('purchase.buy', $sound) }}')"
                                            class="px-3.5 py-2 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 text-xs font-black cursor-pointer"
                                        >
                                            Comprar
                                        </button>
                                    @endif
                                @else
                                    <a
                                        href="{{ route('marketplace.show', $sound) }}"
                                        class="tooltip tooltip-top w-8 h-8 rounded-full bg-zinc-900 hover:bg-black text-white inline-flex items-center justify-center flex-shrink-0 transition-all hover:scale-105"
                                        data-tip="{{ __('Ver Pack') }}"
                                        aria-label="{{ __('Ver Pack') }}"
                                    >
                                        <i data-lucide="eye" class="w-4 h-4"></i>
                                    </a>
                                @endauth
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

    @elseif($sectionMeta['layout'] === 'gallery')
        <!-- LAYOUT GALERÍA VISUAL (Image) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
            @foreach($products as $img)
                @php
                    $imgDiscount = $img->getActiveDiscount($currentUser);
                    $imgFinalPrice = $imgDiscount ? (float) $imgDiscount['final_price'] : (float) $img->price;
                @endphp
                <div class="bg-white rounded-3xl p-4 border border-zinc-200/80 hover:border-zinc-300 transition-all flex flex-col justify-between group">
                    <div>
                        <div class="aspect-square rounded-2xl overflow-hidden bg-zinc-900 relative mb-3 border border-zinc-100">
                            <a href="{{ route('marketplace.show', $img) }}" class="block w-full h-full relative">
                                @if($imgDiscount)
                                    <span class="absolute top-2.5 right-2.5 z-20 px-2.5 py-0.5 rounded-full bg-[#8be836] text-zinc-950 text-[10px] font-black">{{ $imgDiscount['badge'] }}</span>
                                @endif
                                <span class="absolute top-2.5 left-2.5 z-20 px-2.5 py-1 rounded-full bg-black/60 backdrop-blur-md text-[10px] font-bold text-white uppercase tracking-wider">
                                    {{ $img->subcategory->name ?? $img->type_label ?? 'Image' }}
                                </span>
                                <img src="{{ $img->cover_url }}" alt="{{ $img->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300 relative z-10" onerror="this.style.opacity='0';">
                                <div class="absolute inset-0 bg-gradient-to-tr from-zinc-950 via-zinc-900 to-amber-950/40 flex items-center justify-center p-4 text-center">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-bold text-amber-200/80"><i data-lucide="palette" class="w-4 h-4"></i> {{ $img->title }}</span>
                                </div>
                            </a>
                            <button
                                type="button"
                                onclick='window.openMediaPreview({!! \App\Support\MediaPreview::jsonPayload($img->quick_preview_url ?: $img->cover_url, $img->quick_preview_type ?: "image", $img->title, $img->user->name ?? "edenti", $img->cover_url, route("marketplace.show", $img)) !!})'
                                class="absolute bottom-2.5 right-2.5 z-20 inline-flex items-center gap-1 px-2.5 py-1.5 rounded-full bg-black/75 hover:bg-black text-white text-[10px] font-black border border-white/15 opacity-100 md:opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer"
                                title="Vista previa en alta resolución"
                            >
                                <i data-lucide="maximize-2" class="w-3 h-3 text-[#8be836]"></i>
                                <span>Preview</span>
                            </button>
                        </div>

                        <div class="px-1">
                            <a href="{{ route('marketplace.show', $img) }}" class="font-extrabold text-sm text-zinc-950 capitalize hover:underline line-clamp-1">
                                {{ $img->title }}
                            </a>
                            @if($img->user)
                                <a href="{{ $img->user->profile_url }}" class="inline-flex items-center gap-1.5 text-xs text-zinc-500 hover:underline mt-1">
                                    <span>{{ $img->user->name }}</span>
                                    @if($img->user->isVerified())
                                        <x-verified-badge size="w-3.5 h-3.5" />
                                    @endif
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-t border-zinc-100 flex items-center justify-between px-1 gap-2">
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-base font-black text-zinc-950">${{ number_format($imgFinalPrice, $imgFinalPrice == floor($imgFinalPrice) ? 0 : 2) }}</span>
                            @if($imgDiscount)
                                <span class="text-[11px] text-zinc-400 line-through">${{ number_format($img->price, 0) }}</span>
                            @endif
                        </div>
                        <div class="flex items-center gap-1.5">
                            <x-like-button
                                :url="route('products.like', $img)"
                                :liked="$img->isLikedBy($currentUser)"
                                :count="$img->likes_count"
                                size="sm"
                            />
                            <x-save-button
                                :product-id="$img->id"
                                :url="route('products.save', $img)"
                                :saved="$img->isSavedBy($currentUser)"
                                :count="$img->saves_count"
                                size="sm"
                            />
                            <a href="{{ route('marketplace.show', $img) }}" class="px-3.5 py-1.5 rounded-full bg-zinc-900 hover:bg-black text-white text-xs font-bold">
                                Ver
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

    @elseif($sectionMeta['layout'] === 'video')
        <!-- LAYOUT VIDEO 16:9 (Videos) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($products as $video)
                @php
                    $vidDiscount = $video->getActiveDiscount($currentUser);
                    $vidFinalPrice = $vidDiscount ? (float) $vidDiscount['final_price'] : (float) $video->price;
                @endphp
                <div class="bg-white rounded-3xl p-4 border border-zinc-200/80 hover:border-zinc-300 transition-all flex flex-col justify-between group">
                    <div>
                        @php
                            $hasVideoPreview = $video->preview_type === 'video' && $video->preview_url;
                        @endphp
                        <div
                            class="aspect-video rounded-2xl overflow-hidden bg-zinc-950 relative mb-3 border border-zinc-100 group/vid"
                            @if($hasVideoPreview)
                                onmouseenter="window.playEdentiHoverVideo(this.querySelector('video'))"
                                onmouseleave="window.stopEdentiHoverVideo(this.querySelector('video'))"
                            @endif
                        >
                            <a href="{{ route('marketplace.show', $video) }}" class="block w-full h-full relative">
                                <span class="absolute top-2.5 left-2.5 z-20 inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-black/70 backdrop-blur-md text-[10px] font-bold text-white uppercase tracking-wider">
                                    <i data-lucide="video" class="w-3 h-3 text-[#8be836]"></i>
                                    <span>{{ $video->subcategory->name ?? $video->type_label ?? 'Video' }}</span>
                                </span>
                                @if($vidDiscount)
                                    <span class="absolute top-2.5 right-2.5 z-20 px-2.5 py-0.5 rounded-full bg-[#8be836] text-zinc-950 text-[10px] font-black">{{ $vidDiscount['badge'] }}</span>
                                @endif
                                <img src="{{ $video->cover_url }}" alt="{{ $video->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300 relative z-10" onerror="this.style.opacity='0';">
                                @if($hasVideoPreview)
                                    <video
                                        src="{{ $video->preview_url }}"
                                        poster="{{ $video->cover_url }}"
                                        muted
                                        loop
                                        playsinline
                                        preload="metadata"
                                        class="absolute inset-0 z-10 w-full h-full object-cover opacity-0 group-hover/vid:opacity-100 transition-opacity duration-300"
                                    ></video>
                                @endif
                            </a>
                            @if($hasVideoPreview)
                                <button
                                    type="button"
                                    onclick='window.openMediaPreview({!! \App\Support\MediaPreview::jsonPayload($video->preview_url, "video", $video->title, $video->user->name ?? "edenti", $video->cover_url, route("marketplace.show", $video)) !!})'
                                    class="absolute bottom-2.5 right-2.5 z-20 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-black/80 hover:bg-black text-white text-[11px] font-black border border-white/15 cursor-pointer transition-transform hover:scale-105"
                                    title="Reproducir video preview"
                                >
                                    <i data-lucide="play" class="w-3.5 h-3.5 text-[#8be836] fill-[#8be836]"></i>
                                    <span>Ver Video</span>
                                </button>
                            @elseif($video->preview_file_path && $video->preview_url)
                                <button
                                    type="button"
                                    onclick='window.openMediaPreview({!! \App\Support\MediaPreview::jsonPayload($video->preview_url, $video->preview_type, $video->title, $video->user->name ?? "edenti", $video->cover_url, route("marketplace.show", $video)) !!})'
                                    class="absolute bottom-2.5 right-2.5 z-20 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-black/80 hover:bg-black text-white text-[11px] font-black border border-white/15 cursor-pointer"
                                    title="Ver preview"
                                >
                                    <i data-lucide="eye" class="w-3.5 h-3.5 text-[#8be836]"></i>
                                    <span>Preview</span>
                                </button>
                            @endif
                        </div>

                        <div class="px-1">
                            <a href="{{ route('marketplace.show', $video) }}" class="font-extrabold text-sm text-zinc-950 capitalize hover:underline line-clamp-1">
                                {{ $video->title }}
                            </a>
                            @if($video->user)
                                <a href="{{ $video->user->profile_url }}" class="inline-flex items-center gap-1.5 text-xs text-zinc-500 hover:underline mt-1">
                                    <span>{{ $video->user->name }}</span>
                                    @if($video->user->isVerified())
                                        <x-verified-badge size="w-3.5 h-3.5" />
                                    @endif
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-t border-zinc-100 flex items-center justify-between px-1 gap-2">
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-base font-black text-zinc-950">${{ number_format($vidFinalPrice, $vidFinalPrice == floor($vidFinalPrice) ? 0 : 2) }}</span>
                            @if($vidDiscount)
                                <span class="text-[11px] text-zinc-400 line-through">${{ number_format($video->price, 0) }}</span>
                            @endif
                        </div>
                        <div class="flex items-center gap-1.5">
                            <x-like-button
                                :url="route('products.like', $video)"
                                :liked="$video->isLikedBy($currentUser)"
                                :count="$video->likes_count"
                                size="sm"
                            />
                            <x-save-button
                                :product-id="$video->id"
                                :url="route('products.save', $video)"
                                :saved="$video->isSavedBy($currentUser)"
                                :count="$video->saves_count"
                                size="sm"
                            />
                            <a
                                href="{{ route('marketplace.show', $video) }}"
                                class="tooltip tooltip-top w-8 h-8 rounded-full bg-zinc-900 hover:bg-black text-white inline-flex items-center justify-center flex-shrink-0 transition-all hover:scale-105"
                                data-tip="{{ __('Ver Pack') }}"
                                aria-label="{{ __('Ver Pack') }}"
                            >
                                <i data-lucide="eye" class="w-4 h-4"></i>
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

    @else
        <!-- LAYOUT CATÁLOGO GENERAL (All y otras categorías) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @include('search.partials.library-cards', ['libraries' => $products])
        </div>
    @endif

    @if($products->hasPages())
        <div class="pt-2">
            {{ $products->links() }}
        </div>
    @endif

    <!-- Modal de Compra Rápida (para vista Sounds) -->
    <div
        x-show="showModal"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
        style="display: none;"
    >
        <div
            @click.away="showModal = false"
            x-show="showModal"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            class="bg-white rounded-[32px] p-6 md:p-8 max-w-md w-full border border-zinc-200/80 text-zinc-900 space-y-5"
        >
            <div class="flex items-center justify-between">
                <span class="inline-block px-3 py-1 rounded-full bg-[#8be836]/20 text-[#5a9c1e] text-[11px] font-black uppercase tracking-wider">
                    Confirmar Compra
                </span>
                <button type="button" @click="showModal = false" class="text-zinc-400 hover:text-zinc-900 p-1 inline-flex items-center cursor-pointer" aria-label="Cerrar"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>

            <div>
                <h3 class="text-xl font-black text-zinc-950 capitalize truncate" x-text="productTitle"></h3>
                <p class="text-xs text-zinc-400 mt-1">El monto será debitado inmediatamente de tus créditos.</p>
            </div>

            <div class="bg-zinc-50 border border-zinc-200/80 rounded-2xl p-4 space-y-2 text-xs">
                <div class="flex justify-between items-center text-zinc-600">
                    <span>Precio del recurso:</span>
                    <span class="font-extrabold text-sm text-zinc-950" x-text="'$' + productPrice.toFixed(2)"></span>
                </div>
                <template x-if="discountAmount > 0">
                    <div class="flex justify-between items-center text-emerald-600 font-bold">
                        <span x-text="discountLabel ? 'Descuento (' + discountLabel + '):' : 'Descuento automático:'"></span>
                        <span x-text="'-$' + discountAmount.toFixed(2)"></span>
                    </div>
                </template>
                <div class="border-t border-zinc-200 pt-2 flex justify-between items-center font-black text-zinc-900">
                    <span>Total a pagar:</span>
                    <span class="text-base text-zinc-950" x-text="'$' + finalPrice.toFixed(2)"></span>
                </div>
                <div class="flex justify-between items-center text-zinc-600 pt-1">
                    <span>Tu saldo disponible:</span>
                    <span class="font-bold text-zinc-900" x-text="'$' + userBalance.toFixed(2)"></span>
                </div>
                <div class="flex justify-between items-center font-bold">
                    <span>Saldo restante:</span>
                    <span :class="(userBalance - finalPrice) >= 0 ? 'text-emerald-600' : 'text-red-500'" x-text="'$' + (userBalance - finalPrice).toFixed(2)"></span>
                </div>
            </div>

            <template x-if="userBalance >= finalPrice">
                <form :action="buyActionUrl" method="POST" class="space-y-2">
                    @csrf
                    <button type="submit" class="w-full py-3.5 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-sm transition-all cursor-pointer">
                        Confirmar y Adquirir
                    </button>
                    <button type="button" @click="showModal = false" class="w-full py-2 text-xs font-bold text-zinc-500 hover:text-zinc-900 text-center cursor-pointer">
                        Cancelar
                    </button>
                </form>
            </template>

            <template x-if="userBalance < finalPrice">
                <div class="space-y-3">
                    <div class="p-3 bg-red-50 text-red-700 text-xs rounded-xl font-medium text-center">
                        No tienes saldo suficiente para completar esta compra.
                    </div>
                    <a href="{{ route('wallet.index') }}" class="block text-center w-full py-3.5 rounded-full bg-zinc-900 hover:bg-black text-white font-bold text-sm">
                        Ir a Recargar Saldo →
                    </a>
                </div>
            </template>
        </div>
    </div>

</div>
@endsection
