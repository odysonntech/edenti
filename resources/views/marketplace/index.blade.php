@extends('layouts.edenti')

@section('content')
@php
    $currentUser = auth()->user();
@endphp
<div 
    x-data="{ 
        showModal: false, 
        productId: null,
        productTitle: '', 
        productPrice: 0,
        discountAmount: 0,
        discountLabel: '',
        buyActionUrl: '', 
        userBalance: {{ $currentUser ? (float) $currentUser->getWallet()->balance : 0 }},
        openBuyModal(id, title, price, discountAmount, discountLabel, url) {
            this.productId = id;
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
    class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start relative"
>

    <!-- Columna Central: Seguidos + Hero + Sounds + Image Gallery -->
    <div class="xl:col-span-9 space-y-6">

        <!-- Carrusel Superior de Creadores Seguidos (sin card, con "Ver feed →" en esquina inferior derecha) -->
        @auth
            @if(isset($followedCreators) && $followedCreators->isNotEmpty())
                <div class="space-y-1">
                    <x-following-creators-carousel
                        :creators="$followedCreators"
                        :show-all="false"
                    />
                    <div class="flex justify-end px-1">
                        <a href="{{ route('marketplace.following') }}" class="text-xs font-bold text-zinc-500 hover:text-zinc-900 transition-colors inline-flex items-center gap-1">
                            {{ __('Ver feed →') }}
                        </a>
                    </div>
                </div>
            @endif
        @endauth

        <!-- Banner Hero: Carrusel de las últimas 5 librerías cargadas -->
        @if($heroProducts->isNotEmpty())
        <div
            x-data="{
                activeSlide: 0,
                total: {{ $heroProducts->count() }},
                timer: null,
                next() { this.activeSlide = (this.activeSlide + 1) % this.total; },
                prev() { this.activeSlide = (this.activeSlide - 1 + this.total) % this.total; },
                goTo(index) { this.activeSlide = index; },
                start() {
                    this.stop();
                    if (this.total > 1) {
                        this.timer = setInterval(() => this.next(), 6000);
                    }
                },
                stop() {
                    if (this.timer) {
                        clearInterval(this.timer);
                        this.timer = null;
                    }
                }
            }"
            x-init="start()"
            @mouseenter="stop()"
            @mouseleave="start()"
            class="relative overflow-hidden rounded-[32px] p-8 md:p-10 border border-zinc-200/90 bg-gradient-to-r from-zinc-100 via-rose-50/60 to-lime-100/70"
        >
            <div class="relative z-10">
                @foreach($heroProducts as $slideIndex => $slideProduct)
                    @php
                        $heroDiscount = $slideProduct->getActiveDiscount($currentUser);
                        $heroFinalPrice = $heroDiscount ? (float) $heroDiscount['final_price'] : (float) $slideProduct->price;
                        $catSlug = strtolower($slideProduct->category->slug ?? '');
                        $typeIcon = match (true) {
                            str_contains($catSlug, 'sound') || str_contains($catSlug, 'music') => 'music',
                            str_contains($catSlug, 'video') => 'video',
                            str_contains($catSlug, 'image') => 'image',
                            default => 'package',
                        };
                    @endphp
                    <div
                        x-show="activeSlide === {{ $slideIndex }}"
                        x-transition:enter="transition ease-out duration-300"
                        x-transition:enter-start="opacity-0 translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        @if($slideIndex > 0) style="display: none;" @endif
                        class="flex flex-col md:flex-row items-center justify-between gap-6"
                    >
                        <div class="space-y-4 max-w-md w-full">
                            <!-- Badge "Nueva librería" -->
                            <div class="flex items-center gap-2">
                                <span class="inline-block px-5 py-2 rounded-full bg-white/90 border border-zinc-200 text-xs font-bold text-zinc-800">
                                    {{ __('Nueva librería') }}
                                </span>
                                @if($heroProducts->count() > 1)
                                    <span class="text-[11px] font-bold text-zinc-500">
                                        {{ $slideIndex + 1 }} / {{ $heroProducts->count() }}
                                    </span>
                                @endif
                            </div>

                            <!-- Autor con Check verificado y enlace a su perfil -->
                            @if($slideProduct->user)
                                <a href="{{ $slideProduct->user->profile_url }}" class="flex items-center gap-1.5 text-xs font-bold hover:underline w-fit">
                                    @if($slideProduct->user->isVerified())
                                        <x-verified-badge size="w-4 h-4" />
                                    @endif
                                    <span class="text-zinc-700">{{ $slideProduct->user->name }}</span>
                                </a>
                            @else
                                <div class="flex items-center gap-1.5 text-xs font-bold text-zinc-700">
                                    <span>Edenti estudio</span>
                                </div>
                            @endif

                            <!-- Título Gigante -->
                            <h1 class="text-3xl md:text-5xl font-black tracking-tight text-zinc-950 capitalize line-clamp-2">
                                {{ $slideProduct->title }}
                            </h1>

                            <!-- Tipo y Precio -->
                            <div class="flex items-center gap-3 flex-wrap text-sm font-semibold text-zinc-600">
                                <span class="flex items-center gap-1.5">
                                    <i data-lucide="{{ $typeIcon }}" class="w-4 h-4"></i>
                                    {{ $slideProduct->type_label ?: ($slideProduct->category->name ?? 'Librería') }}
                                </span>
                                <span>•</span>
                                <span class="text-zinc-900 font-bold">${{ number_format($heroFinalPrice, $heroFinalPrice == floor($heroFinalPrice) ? 0 : 2) }}</span>
                                @if($heroDiscount)
                                    <span class="text-xs text-zinc-400 line-through">${{ number_format($slideProduct->price, 0) }}</span>
                                    <span class="px-2 py-0.5 rounded-full bg-[#8be836] text-zinc-950 text-[11px] font-black">{{ $heroDiscount['badge'] }}</span>
                                @endif
                            </div>

                            <!-- Botones de Acción -->
                            <div class="pt-2 flex items-center gap-3 flex-wrap">
                                <a href="{{ route('marketplace.show', $slideProduct) }}" class="inline-flex items-center gap-2 bg-zinc-900 hover:bg-black text-white px-6 py-3 rounded-full text-sm font-bold transition-transform hover:scale-[1.02]">
                                    {{ __('Ver Librería') }}
                                </a>
                                @auth
                                    @if(auth()->user()->hasPurchased($slideProduct->id))
                                        <a href="{{ route('purchase.download', $slideProduct) }}" class="inline-flex items-center gap-1.5 bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 px-6 py-3 rounded-full text-sm font-bold transition-transform hover:scale-[1.02]">
                                            <i data-lucide="download" class="w-4 h-4"></i>
                                            <span>{{ __('Descargar') }}</span>
                                        </a>
                                    @elseif(auth()->id() !== $slideProduct->user_id)
                                        <button
                                            type="button"
                                            @click="openBuyModal({{ $slideProduct->id }}, {{ Js::from($slideProduct->title) }}, {{ (float) $slideProduct->price }}, {{ $heroDiscount ? (float) $heroDiscount['amount'] : 0 }}, {{ Js::from($heroDiscount['label'] ?? '') }}, '{{ route('purchase.buy', $slideProduct) }}')"
                                            class="inline-flex items-center gap-1.5 bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 px-6 py-3 rounded-full text-sm font-bold transition-transform hover:scale-[1.02] cursor-pointer"
                                        >
                                            {{ __('Comprar') }} (${{ number_format($heroFinalPrice, $heroFinalPrice == floor($heroFinalPrice) ? 0 : 2) }})
                                        </button>
                                    @endif
                                @endauth
                                <x-like-button
                                    :url="route('products.like', $slideProduct)"
                                    :liked="$slideProduct->isLikedBy($currentUser)"
                                    :count="$slideProduct->likes_count"
                                    size="md"
                                    variant="hero"
                                />
                                <x-save-button
                                    :product-id="$slideProduct->id"
                                    :url="route('products.save', $slideProduct)"
                                    :saved="$slideProduct->isSavedBy($currentUser)"
                                    :count="$slideProduct->saves_count"
                                    size="md"
                                    variant="hero"
                                />
                            </div>
                        </div>

                        <!-- Portada de la Librería con Preview Rápido (Audio / Video / Imagen) -->
                        @php
                            $heroPreviewType = $slideProduct->quick_preview_type;
                            $heroPreviewUrl = $slideProduct->quick_preview_url;
                        @endphp
                        <div
                            class="w-full md:w-72 h-72 rounded-3xl overflow-hidden bg-zinc-950 flex-shrink-0 border border-zinc-800 relative flex items-center justify-center group"
                            @if($heroPreviewType === 'video' && $heroPreviewUrl)
                                onmouseenter="window.playEdentiHoverVideo(this.querySelector('video'))"
                                onmouseleave="window.stopEdentiHoverVideo(this.querySelector('video'))"
                            @endif
                        >
                            <a href="{{ route('marketplace.show', $slideProduct) }}" class="absolute inset-0 z-10">
                                <img
                                    src="{{ $slideProduct->cover_url }}"
                                    alt="{{ $slideProduct->title }}"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                    onerror="this.style.opacity='0';"
                                >
                                @if($heroPreviewType === 'video' && $heroPreviewUrl)
                                    <video
                                        src="{{ $heroPreviewUrl }}"
                                        poster="{{ $slideProduct->cover_url }}"
                                        muted
                                        loop
                                        playsinline
                                        preload="metadata"
                                        class="absolute inset-0 w-full h-full object-cover opacity-0 group-hover:opacity-100 transition-opacity duration-300"
                                    ></video>
                                @endif
                            </a>
                            <div class="absolute inset-0 bg-gradient-to-b from-zinc-900 via-black to-zinc-950 flex flex-col items-center justify-center p-6 text-center pointer-events-none">
                                <div class="w-20 h-20 mb-3 text-amber-400 flex items-center justify-center">
                                    <i data-lucide="crown" class="w-14 h-14"></i>
                                </div>
                                <span class="text-xs uppercase tracking-widest text-amber-300 font-extrabold">Edenti Originals</span>
                                <span class="text-[10px] text-zinc-500 mt-1 line-clamp-1 capitalize">{{ $slideProduct->title }}</span>
                            </div>

                            @if($heroPreviewType && $heroPreviewUrl)
                                <button
                                    type="button"
                                    onclick='window.openMediaPreview({!! \App\Support\MediaPreview::jsonPayload($heroPreviewUrl, $heroPreviewType, $slideProduct->title, $slideProduct->user->name ?? "edenti", $slideProduct->cover_url, route("marketplace.show", $slideProduct)) !!})'
                                    class="absolute bottom-3.5 right-3.5 z-20 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-black/80 hover:bg-black text-white text-[11px] font-black border border-white/15 transition-all cursor-pointer"
                                    title="{{ \App\Support\MediaPreview::label($heroPreviewType) }}"
                                >
                                    @if($heroPreviewType === 'video')
                                        <i data-lucide="play" class="w-3.5 h-3.5 text-[#8be836] fill-[#8be836]"></i>
                                        <span>{{ __('Ver Video') }}</span>
                                    @elseif($heroPreviewType === 'audio')
                                        <i data-lucide="play" class="w-3.5 h-3.5 text-[#8be836] fill-[#8be836]"></i>
                                        <span>{{ __('Escuchar Demo') }}</span>
                                    @else
                                        <i data-lucide="maximize-2" class="w-3.5 h-3.5 text-[#8be836]"></i>
                                        <span>{{ __('Vista Previa') }}</span>
                                    @endif
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach

                @if($heroProducts->count() > 1)
                    <!-- Controles del Carrusel -->
                    <div class="mt-6 pt-4 border-t border-zinc-200/70 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-2">
                            @foreach($heroProducts as $dotIndex => $dotProduct)
                                <button
                                    type="button"
                                    @click="goTo({{ $dotIndex }})"
                                    :class="activeSlide === {{ $dotIndex }} ? 'w-8 bg-[#8be836]' : 'w-2.5 bg-zinc-400/50 hover:bg-zinc-500'"
                                    class="h-2.5 rounded-full transition-all duration-300 cursor-pointer"
                                    title="{{ $dotProduct->title }}"
                                    aria-label="Ver librería {{ $dotIndex + 1 }}: {{ $dotProduct->title }}"
                                ></button>
                            @endforeach
                        </div>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="prev()"
                                class="w-9 h-9 rounded-full bg-white/90 hover:bg-white border border-zinc-200 text-zinc-800 flex items-center justify-center transition-colors cursor-pointer"
                                aria-label="Librería anterior"
                            >
                                <i data-lucide="chevron-left" class="w-4 h-4"></i>
                            </button>
                            <button
                                type="button"
                                @click="next()"
                                class="w-9 h-9 rounded-full bg-white/90 hover:bg-white border border-zinc-200 text-zinc-800 flex items-center justify-center transition-colors cursor-pointer"
                                aria-label="Siguiente librería"
                            >
                                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        </div>
        @endif

        <!-- FEED INFINITO ADAPTATIVO ("Para ti": Librerías + Ítems + Creadores con Filtros Básicos) -->
        <section
            x-data="{
                type: @js($feedFilters['type'] ?? 'all'),
                category: @js($feedFilters['category'] ?? 'all'),
                price: @js($feedFilters['price'] ?? 'all'),
                sort: @js($feedFilters['sort'] ?? 'for_you'),
                page: {{ (int) ($initialFeed['next_page'] ?? 2) }},
                hasMore: {{ ($initialFeed['has_more'] ?? false) ? 'true' : 'false' }},
                total: {{ (int) ($initialFeed['total'] ?? 0) }},
                loading: false,
                observer: null,
                init() {
                    this.$nextTick(() => {
                        if ('IntersectionObserver' in window && this.$refs.sentinel) {
                            this.observer = new IntersectionObserver((entries) => {
                                if (entries.some(e => e.isIntersecting) && this.hasMore && !this.loading) {
                                    this.loadMore(false);
                                }
                            }, { rootMargin: '320px' });
                            this.observer.observe(this.$refs.sentinel);
                        }
                    });
                },
                applyFilter() {
                    this.page = 1;
                    this.hasMore = true;
                    this.loadMore(true);
                },
                setType(nextType) {
                    if (this.type === nextType) return;
                    this.type = nextType;
                    this.applyFilter();
                },
                resetFilters() {
                    this.type = 'all';
                    this.category = 'all';
                    this.price = 'all';
                    this.sort = 'for_you';
                    this.applyFilter();
                },
                async loadMore(replace = false) {
                    if (this.loading || (!replace && !this.hasMore)) return;
                    this.loading = true;
                    const targetPage = replace ? 1 : this.page;
                    const params = new URLSearchParams({
                        page: String(targetPage),
                        type: this.type,
                        category: this.category,
                        price: this.price,
                        sort: this.sort
                    });

                    try {
                        const res = await fetch(`{{ route('home.feed') }}?${params.toString()}`, {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        if (!res.ok) throw new Error('Feed error');
                        const data = await res.json();

                        const grid = this.$refs.feedGrid;
                        if (grid) {
                            if (replace) {
                                grid.innerHTML = data.html || '';
                            } else if (data.html) {
                                grid.insertAdjacentHTML('beforeend', data.html);
                            }
                            if (window.Alpine && typeof window.Alpine.initTree === 'function') {
                                window.Alpine.initTree(grid);
                            }
                        }

                        this.hasMore = !!data.has_more;
                        this.page = parseInt(data.next_page, 10) || (targetPage + 1);
                        this.total = parseInt(data.total, 10) || 0;

                        this.$nextTick(() => {
                            if (window.createIcons) window.createIcons();
                        });
                    } catch (err) {
                        console.error('Home feed error:', err);
                    } finally {
                        this.loading = false;
                    }
                }
            }"
            class="space-y-5"
        >
            <!-- Cabecera + Filtros Básicos -->
            <div class="bg-white rounded-3xl p-5 md:p-6 border border-zinc-200/80 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h2 class="text-xl md:text-2xl font-black text-zinc-950 tracking-tight flex items-center gap-2">
                                <i data-lucide="sparkles" class="w-5 h-5 text-[#8be836]"></i>
                                <span>{{ __('Para ti') }}</span>
                            </h2>
                            <span class="px-2.5 py-0.5 rounded-full bg-[#8be836]/20 text-[#5a9c1e] text-[10px] font-black uppercase tracking-wider">
                                {{ __('Adaptativo') }}
                            </span>
                        </div>
                        <p class="text-xs text-zinc-500 mt-0.5">
                            @if(!empty($initialFeed['profile_summary']['top_categories']))
                                {{ __('Aprendiendo de tus gustos') }} · <strong class="text-zinc-800">{{ implode(', ', $initialFeed['profile_summary']['top_categories']) }}</strong>
                            @else
                                {{ __('Feed inteligente basado en tus gustos') }} — {{ __('librerías, ítems y creadores') }}.
                            @endif
                        </p>
                    </div>

                    <div class="flex items-center gap-2 text-xs text-zinc-400 font-bold">
                        <span x-text="total">{{ (int) ($initialFeed['total'] ?? 0) }}</span>
                        <span>{{ __('resultados') }}</span>
                    </div>
                </div>

                <!-- Barra de Filtros Básicos -->
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pt-2 border-t border-zinc-100">
                    <!-- Píldoras de Tipo: Todo / Librerías / Ítems / Creadores -->
                    <div class="min-w-0 flex-1">
                        <x-pill-swiper :space-between="8">
                            @foreach([
                                'all' => ['label' => __('Todo'), 'icon' => 'sparkles'],
                                'libraries' => ['label' => __('Librerías'), 'icon' => 'layers'],
                                'items' => ['label' => __('Ítems'), 'icon' => 'file-audio'],
                                'creators' => ['label' => __('Creadores'), 'icon' => 'users'],
                            ] as $tKey => $tMeta)
                                <div class="swiper-slide !w-auto">
                                    <button
                                        type="button"
                                        @click="setType('{{ $tKey }}')"
                                        :class="type === '{{ $tKey }}' ? 'bg-[#8be836] text-zinc-950 font-black border-[#8be836]' : 'bg-zinc-100 text-zinc-600 hover:bg-zinc-200 border-transparent'"
                                        class="px-3.5 py-2 rounded-full text-xs font-bold border transition-all inline-flex items-center gap-1.5 cursor-pointer whitespace-nowrap"
                                    >
                                        <i data-lucide="{{ $tMeta['icon'] }}" class="w-3.5 h-3.5"></i>
                                        <span>{{ $tMeta['label'] }}</span>
                                    </button>
                                </div>
                            @endforeach
                        </x-pill-swiper>
                    </div>

                    <!-- Selectores Básicos: Categoría, Precio, Orden -->
                    <div class="flex items-center gap-2 flex-wrap">
                        <select
                            x-model="category"
                            @change="applyFilter()"
                            aria-label="{{ __('Categoría') }}"
                            class="bg-zinc-50 border border-zinc-200 rounded-full px-3.5 py-2 text-xs font-bold text-zinc-700 focus:outline-none focus:ring-2 focus:ring-[#8be836] cursor-pointer"
                        >
                            <option value="all">{{ __('Todas las categorías') }}</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->slug }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>

                        <select
                            x-model="price"
                            @change="applyFilter()"
                            x-show="type !== 'creators'"
                            aria-label="{{ __('Precio') }}"
                            class="bg-zinc-50 border border-zinc-200 rounded-full px-3.5 py-2 text-xs font-bold text-zinc-700 focus:outline-none focus:ring-2 focus:ring-[#8be836] cursor-pointer"
                        >
                            <option value="all">{{ __('Cualquier precio') }}</option>
                            <option value="free">{{ __('Gratis') }}</option>
                            <option value="under_20">{{ __('Menos de $20') }}</option>
                            <option value="20_to_50">$20 – $50</option>
                            <option value="over_50">{{ __('Más de $50') }}</option>
                        </select>

                        <select
                            x-model="sort"
                            @change="applyFilter()"
                            aria-label="{{ __('Ordenar por') }}"
                            class="bg-zinc-50 border border-zinc-200 rounded-full px-3.5 py-2 text-xs font-bold text-zinc-700 focus:outline-none focus:ring-2 focus:ring-[#8be836] cursor-pointer"
                        >
                            <option value="for_you">{{ __('Para ti') }}</option>
                            <option value="latest">{{ __('Más recientes') }}</option>
                            <option value="popular">{{ __('Populares') }}</option>
                        </select>

                        <button
                            type="button"
                            x-show="type !== 'all' || category !== 'all' || price !== 'all' || sort !== 'for_you'"
                            x-cloak
                            @click="resetFilters()"
                            class="px-3 py-2 rounded-full bg-zinc-100 hover:bg-zinc-200 text-zinc-600 text-xs font-bold cursor-pointer inline-flex items-center gap-1"
                            title="{{ __('Restablecer filtros') }}"
                        >
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Grid Mixto Infinito (Librerías + Ítems + Creadores) -->
            <div x-ref="feedGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @include('marketplace.partials.feed-cards', ['entries' => $initialFeed['entries'] ?? []])
            </div>

            <!-- Estado Vacío -->
            <div x-show="!loading && total === 0" x-cloak class="bg-white rounded-3xl p-12 border border-zinc-200/80 text-center space-y-3" style="display: none;">
                <i data-lucide="search-x" class="w-10 h-10 text-zinc-300 mx-auto"></i>
                <h3 class="text-sm font-black text-zinc-800">{{ __('No hay resultados con estos filtros') }}</h3>
                <button type="button" @click="resetFilters()" class="px-5 py-2 rounded-full bg-[#8be836] text-zinc-950 font-black text-xs cursor-pointer">
                    {{ __('Restablecer filtros') }}
                </button>
            </div>

            <!-- Indicador de Carga + Sentinel para Scroll Infinito -->
            <div x-ref="sentinel" class="py-4 flex flex-col items-center justify-center gap-3">
                <div x-show="loading" x-cloak class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white border border-zinc-200 text-xs font-bold text-zinc-600" style="display: none;">
                    <span class="w-3.5 h-3.5 rounded-full border-2 border-[#8be836] border-t-transparent animate-spin"></span>
                    <span>{{ __('Cargando recomendaciones...') }}</span>
                </div>

                <button
                    type="button"
                    x-show="hasMore && !loading"
                    @click="loadMore(false)"
                    class="px-5 py-2.5 rounded-full bg-white hover:bg-zinc-100 border border-zinc-200 text-zinc-800 text-xs font-black transition-colors cursor-pointer inline-flex items-center gap-1.5"
                >
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    <span>{{ __('Cargar más') }}</span>
                </button>

                <p x-show="!hasMore && !loading && total > 0" x-cloak class="text-xs font-semibold text-zinc-400" style="display: none;">
                    {{ __('Has visto todas las recomendaciones disponibles') }}
                </p>
            </div>
        </section>

    </div>

    <!-- Sidebar Derecho: Contenedor lateral -->
    <div class="xl:col-span-3 space-y-5">
        
        <!-- Tarjeta Superior Negra con Cover de Corona (Se desplaza con el scroll) -->
        <div class="bg-zinc-950 rounded-3xl p-5 text-white relative overflow-hidden">
            <span class="inline-block px-3 py-1 rounded-full bg-white/20 text-[10px] font-bold uppercase tracking-wider mb-3">
                New library
            </span>
            <div class="aspect-video w-full rounded-2xl overflow-hidden bg-zinc-900 mb-3 border border-zinc-800 relative flex items-center justify-center">
                <img 
                    src="{{ $heroProduct ? $heroProduct->cover_url : '' }}" 
                    alt="New Library" 
                    class="w-full h-full object-cover relative z-10"
                    onerror="this.style.opacity='0';"
                >
                <div class="absolute inset-0 bg-gradient-to-t from-black via-zinc-900 to-zinc-800 flex items-center justify-center">
                    <span class="inline-flex items-center gap-2 text-amber-400 text-2xl font-black"><i data-lucide="crown" class="w-6 h-6"></i> EDENTI</span>
                </div>
            </div>
            <div class="flex items-center justify-between text-xs text-zinc-400">
                <span>Edenti Originals</span>
                <span class="text-[#8be836] font-bold">Featured</span>
            </div>
        </div>

        <!-- Sección "New library" ÚNICA FIJA DEL LADO DERECHO (Sticky al scroll) -->
        <div class="xl:sticky xl:top-[76px] xl:max-h-[calc(100vh-92px)] overflow-y-auto bg-white rounded-3xl p-5 border border-zinc-200/80 space-y-4">
            <div>
                <h3 class="text-base font-black text-zinc-900 tracking-tight">{{ __('Nuevas librerías') }}</h3>
                <div class="flex items-center gap-1.5 text-xs text-zinc-400 mt-0.5">
                    <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                    <span>{{ __('Recién publicadas en edenti') }}</span>
                </div>
            </div>

            <!-- Items en miniatura de la barra lateral -->
            <div class="space-y-3">
                @foreach($heroProducts->take(6) as $sidebarItem)
                    @php
                        $sidebarDiscount = $sidebarItem->getActiveDiscount($currentUser);
                        $sidebarFinalPrice = $sidebarDiscount ? (float) $sidebarDiscount['final_price'] : (float) $sidebarItem->price;
                    @endphp
                    <div class="flex items-center gap-3 p-2 rounded-2xl hover:bg-zinc-50 transition-colors group">
                        <div class="w-12 h-12 rounded-xl overflow-hidden bg-zinc-900 flex-shrink-0 border border-zinc-100 relative flex items-center justify-center">
                            <img 
                                src="{{ $sidebarItem->cover_url }}" 
                                alt="{{ $sidebarItem->title }}" 
                                class="w-full h-full object-cover relative z-10"
                                onerror="this.style.opacity='0';"
                            >
                            <span class="absolute text-zinc-500"><i data-lucide="crown" class="w-3.5 h-3.5"></i></span>
                            @if($sidebarItem->preview_file_path && $sidebarItem->preview_url)
                                <button
                                    type="button"
                                    onclick='window.openMediaPreview({!! \App\Support\MediaPreview::jsonPayload($sidebarItem->preview_url, $sidebarItem->preview_type ?? "audio", $sidebarItem->title, $sidebarItem->user->name ?? "edenti", $sidebarItem->cover_url, route("marketplace.show", $sidebarItem)) !!})'
                                    class="absolute inset-0 bg-black/60 text-white flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity z-20 cursor-pointer"
                                    title="{{ \App\Support\MediaPreview::label($sidebarItem->preview_type ?? 'audio') }}"
                                >
                                    <i data-lucide="play" class="w-3.5 h-3.5 fill-current text-[#8be836]"></i>
                                </button>
                            @endif
                        </div>
                        <a href="{{ route('marketplace.show', $sidebarItem) }}" class="min-w-0 flex-1 flex items-center justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <h4 class="text-xs font-bold text-zinc-900 truncate group-hover:text-black">
                                    {{ $sidebarItem->title }}
                                </h4>
                                <p class="text-[11px] text-zinc-400 truncate">{{ $sidebarItem->user->name ?? 'Edenti' }}</p>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <span class="text-xs font-extrabold text-zinc-900 block">
                                    ${{ number_format($sidebarFinalPrice, $sidebarFinalPrice == floor($sidebarFinalPrice) ? 0 : 2) }}
                                </span>
                                @if($sidebarDiscount)
                                    <span class="text-[10px] text-zinc-400 line-through">${{ number_format($sidebarItem->price, 0) }}</span>
                                @endif
                            </div>
                        </a>
                        <x-save-button
                            :product-id="$sidebarItem->id"
                            :url="route('products.save', $sidebarItem)"
                            :saved="$sidebarItem->isSavedBy($currentUser)"
                            :count="$sidebarItem->saves_count"
                            size="sm"
                            :show-count="false"
                            class="flex-shrink-0"
                        />
                    </div>
                @endforeach
            </div>

            <!-- Botón para ver todo el catálogo -->
            <a href="{{ route('marketplace.index') }}" class="block text-center py-2.5 rounded-full bg-zinc-100 hover:bg-zinc-200 text-zinc-800 text-xs font-bold transition-colors">
                {{ __('Explorar Catálogo Completo') }}
            </a>
        </div>

    </div>

    <!-- Modal de Confirmación de Compra con Saldo de Billetera (Alpine.js) -->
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

            <!-- Resumen Financiero -->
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

            <!-- Botones de Acción -->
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
                    <a href="{{ route('wallet.index') }}" class="block text-center w-full py-3.5 rounded-full bg-zinc-900 hover:bg-black text-white font-bold text-sm ">
                        Ir a Recargar Saldo →
                    </a>
                </div>
            </template>
        </div>
    </div>

</div>
@endsection
