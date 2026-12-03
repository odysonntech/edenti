@extends('layouts.edenti')

@section('content')
@php
    $currentUser = auth()->user();
    $startRank = ($trendingProducts->currentPage() - 1) * $trendingProducts->perPage();
@endphp

<div class="space-y-6 pb-10">

    <!-- Encabezado Trends -->
    <div class="rounded-[32px] p-6 md:p-8 bg-white border border-zinc-200/80 space-y-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#8be836]/25 border border-[#8be836]/40 text-zinc-900 text-[11px] font-black uppercase tracking-wider">
                    <i data-lucide="flame" class="w-3.5 h-3.5"></i>
                    <span>{{ __('Ranking en Vivo') }}</span>
                </span>
                <h1 class="text-3xl md:text-4xl font-black text-zinc-950 tracking-tight">
                    {{ __('Tendencias en edenti') }}
                </h1>
                <p class="text-xs md:text-sm text-zinc-500 max-w-2xl">
                    {{ __('Las librerías más populares del marketplace ordenadas por actividad real: ventas acumuladas y me gusta de la comunidad.') }}
                </p>
            </div>

            <!-- Resumen rápido -->
            <div class="grid grid-cols-3 gap-2.5 flex-shrink-0">
                <div class="px-4 py-3 rounded-2xl bg-zinc-50 border border-zinc-200/80 text-center">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-400 block">{{ __('Librerías') }}</span>
                    <span class="text-lg font-black text-zinc-950">{{ number_format($stats->total_libraries ?? 0) }}</span>
                </div>
                <div class="px-4 py-3 rounded-2xl bg-zinc-50 border border-zinc-200/80 text-center">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-400 block">{{ __('Ventas') }}</span>
                    <span class="text-lg font-black text-zinc-950">{{ number_format($stats->total_sales ?? 0) }}</span>
                </div>
                <div class="px-4 py-3 rounded-2xl bg-zinc-50 border border-zinc-200/80 text-center">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-zinc-400 block">{{ __('Me gusta') }}</span>
                    <span class="text-lg font-black text-rose-600">{{ number_format($stats->total_likes ?? 0) }}</span>
                </div>
            </div>
        </div>

        <!-- Filtros de Categoría y Métrica -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-4 border-t border-zinc-100">
            <!-- Categorías con Swiper -->
            <x-pill-swiper class="flex-1 min-w-0">
                @php
                    $trendCats = [
                        'all' => ['label' => __('Todo'), 'icon' => 'layout-grid'],
                        'sounds' => ['label' => __('Sounds'), 'icon' => 'music'],
                        'image' => ['label' => __('Image'), 'icon' => 'image'],
                        'videos' => ['label' => __('Videos'), 'icon' => 'video'],
                    ];
                @endphp
                @foreach($trendCats as $slug => $meta)
                    <div class="swiper-slide">
                        <a
                            href="{{ route('marketplace.trends', ['category' => $slug, 'metric' => $metric]) }}"
                            @if($selectedCategory === $slug) data-active-pill="true" @endif
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-xs font-bold whitespace-nowrap transition-all {{ $selectedCategory === $slug ? 'bg-[#8be836] text-zinc-950 font-black' : 'bg-zinc-100 text-zinc-600 hover:bg-zinc-200' }}"
                        >
                            <i data-lucide="{{ $meta['icon'] }}" class="w-3.5 h-3.5"></i>
                            <span>{{ $meta['label'] }}</span>
                        </a>
                    </div>
                @endforeach
            </x-pill-swiper>

            <!-- Criterio de ranking -->
            <div class="flex items-center gap-1.5 p-1 rounded-2xl bg-zinc-100 text-xs font-bold self-start sm:self-auto">
                <a
                    href="{{ route('marketplace.trends', ['category' => $selectedCategory, 'metric' => 'score']) }}"
                    class="px-3 py-1.5 rounded-xl transition-all inline-flex items-center gap-1 {{ $metric === 'score' ? 'bg-white text-zinc-950' : 'text-zinc-600 hover:text-zinc-950' }}"
                >
                    <i data-lucide="flame" class="w-3.5 h-3.5"></i>
                    <span>{{ __('En Tendencia') }}</span>
                </a>
                <a
                    href="{{ route('marketplace.trends', ['category' => $selectedCategory, 'metric' => 'sales']) }}"
                    class="px-3 py-1.5 rounded-xl transition-all inline-flex items-center gap-1 {{ $metric === 'sales' ? 'bg-white text-zinc-950' : 'text-zinc-600 hover:text-zinc-950' }}"
                >
                    <i data-lucide="trending-up" class="w-3.5 h-3.5"></i>
                    <span>{{ __('Más Vendidos') }}</span>
                </a>
                <a
                    href="{{ route('marketplace.trends', ['category' => $selectedCategory, 'metric' => 'likes']) }}"
                    class="px-3 py-1.5 rounded-xl transition-all inline-flex items-center gap-1 {{ $metric === 'likes' ? 'bg-white text-zinc-950' : 'text-zinc-600 hover:text-zinc-950' }}"
                >
                    <i data-lucide="heart" class="w-3.5 h-3.5"></i>
                    <span>{{ __('Más Gustados') }}</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Podio Top 3 (Solo en página 1 si hay resultados) -->
    @if($topThree->isNotEmpty())
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            @foreach($topThree as $idx => $topProduct)
                @php
                    $rank = $idx + 1;
                    $discount = $topProduct->getActiveDiscount($currentUser);
                    $finalPrice = $discount ? (float) $discount['final_price'] : (float) $topProduct->price;
                    $isFirst = $rank === 1;
                @endphp
                <div class="rounded-[28px] p-5 border flex flex-col justify-between transition-all {{ $isFirst ? 'bg-zinc-950 text-white border-zinc-800' : 'bg-white border-zinc-200/80 text-zinc-900' }}">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black {{ $isFirst ? 'bg-[#8be836] text-zinc-950' : 'bg-zinc-100 text-zinc-900' }}">
                                <i data-lucide="trophy" class="w-3.5 h-3.5"></i>
                                <span>#{{ $rank }} en Tendencia</span>
                            </span>
                            @if($discount)
                                <span class="px-2.5 py-0.5 rounded-full bg-[#8be836] text-zinc-950 text-[10px] font-black">{{ $discount['badge'] }}</span>
                            @endif
                        </div>

                        @php
                            $topPreviewType = $topProduct->quick_preview_type;
                            $topPreviewUrl = $topProduct->quick_preview_url;
                        @endphp
                        <div
                            class="aspect-video rounded-2xl overflow-hidden bg-zinc-900 border {{ $isFirst ? 'border-zinc-800' : 'border-zinc-100' }} relative group"
                            @if($topPreviewType === 'video' && $topPreviewUrl)
                                onmouseenter="window.playEdentiHoverVideo(this.querySelector('video'))"
                                onmouseleave="window.stopEdentiHoverVideo(this.querySelector('video'))"
                            @endif
                        >
                            <a href="{{ route('marketplace.show', $topProduct) }}" class="block w-full h-full relative">
                                <img
                                    src="{{ $topProduct->cover_url }}"
                                    alt="{{ $topProduct->title }}"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                    onerror="this.style.opacity='0';"
                                >
                                @if($topPreviewType === 'video' && $topPreviewUrl)
                                    <video
                                        src="{{ $topPreviewUrl }}"
                                        poster="{{ $topProduct->cover_url }}"
                                        muted
                                        loop
                                        playsinline
                                        preload="metadata"
                                        class="absolute inset-0 w-full h-full object-cover opacity-0 group-hover:opacity-100 transition-opacity duration-300"
                                    ></video>
                                @endif
                                <span class="absolute bottom-2.5 left-2.5 z-10 px-2.5 py-1 rounded-full bg-black/70 backdrop-blur-md text-white text-[10px] font-bold uppercase tracking-wider">
                                    {{ $topProduct->type_label ?: ($topProduct->category->name ?? 'Pack') }}
                                </span>
                            </a>
                            @if($topPreviewType && $topPreviewUrl)
                                <button
                                    type="button"
                                    onclick='window.openMediaPreview({!! \App\Support\MediaPreview::jsonPayload($topPreviewUrl, $topPreviewType, $topProduct->title, $topProduct->user->name ?? "edenti", $topProduct->cover_url, route("marketplace.show", $topProduct)) !!})'
                                    class="absolute bottom-2.5 right-2.5 z-20 inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-black/80 hover:bg-black text-white text-[10px] font-black border border-white/15 cursor-pointer"
                                    title="{{ \App\Support\MediaPreview::label($topPreviewType) }}"
                                >
                                    @if($topPreviewType === 'image')
                                        <i data-lucide="maximize-2" class="w-3 h-3 text-[#8be836]"></i>
                                        <span>Preview</span>
                                    @else
                                        <i data-lucide="play" class="w-3 h-3 text-[#8be836] fill-[#8be836]"></i>
                                        <span>{{ $topPreviewType === 'video' ? 'Video' : 'Demo' }}</span>
                                    @endif
                                </button>
                            @endif
                        </div>

                        <div>
                            <a href="{{ route('marketplace.show', $topProduct) }}" class="text-lg font-black capitalize hover:underline line-clamp-1 {{ $isFirst ? 'text-white' : 'text-zinc-950' }}">
                                {{ $topProduct->title }}
                            </a>
                            @if($topProduct->user)
                                <a href="{{ $topProduct->user->profile_url }}" class="inline-flex items-center gap-1.5 text-xs mt-1 hover:underline {{ $isFirst ? 'text-zinc-400' : 'text-zinc-500' }}">
                                    <span>{{ $topProduct->user->name }}</span>
                                    @if($topProduct->user->isVerified())
                                        <x-verified-badge size="w-3.5 h-3.5" />
                                    @endif
                                </a>
                            @endif
                        </div>

                        <div class="flex items-center gap-4 text-xs font-semibold {{ $isFirst ? 'text-zinc-400' : 'text-zinc-500' }}">
                            <span class="inline-flex items-center gap-1">
                                <i data-lucide="shopping-bag" class="w-3.5 h-3.5"></i>
                                <span>{{ $topProduct->sales_count }} ventas</span>
                            </span>
                            <span class="inline-flex items-center gap-1">
                                <i data-lucide="package" class="w-3.5 h-3.5"></i>
                                <span>{{ $topProduct->items_count }} ítems</span>
                            </span>
                        </div>
                    </div>

                    <div class="mt-5 pt-4 border-t {{ $isFirst ? 'border-zinc-800' : 'border-zinc-100' }} flex items-center justify-between gap-2">
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-xl font-black {{ $isFirst ? 'text-[#8be836]' : 'text-zinc-950' }}">
                                ${{ number_format($finalPrice, $finalPrice == floor($finalPrice) ? 0 : 2) }}
                            </span>
                            @if($discount)
                                <span class="text-xs line-through text-zinc-400">${{ number_format($topProduct->price, 0) }}</span>
                            @endif
                        </div>

                        <div class="flex items-center gap-1.5">
                            <x-like-button
                                :url="route('products.like', $topProduct)"
                                :liked="$topProduct->isLikedBy($currentUser)"
                                :count="$topProduct->likes_count"
                                size="sm"
                            />
                            <x-save-button
                                :product-id="$topProduct->id"
                                :url="route('products.save', $topProduct)"
                                :saved="$topProduct->isSavedBy($currentUser)"
                                :count="$topProduct->saves_count"
                                size="sm"
                            />
                            <a
                                href="{{ route('marketplace.show', $topProduct) }}"
                                class="tooltip tooltip-top w-8 h-8 rounded-full inline-flex items-center justify-center flex-shrink-0 transition-all hover:scale-105 {{ $isFirst ? 'bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950' : 'bg-zinc-900 hover:bg-black text-white' }}"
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
    @endif

    <!-- Lista Ranking Completa -->
    <div class="bg-white rounded-[32px] p-6 md:p-8 border border-zinc-200/80 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-black text-zinc-950 tracking-tight">Ranking Completo</h2>
            <span class="text-xs font-semibold text-zinc-400">{{ $trendingProducts->total() }} librerías clasificadas</span>
        </div>

        @if($trendingProducts->isEmpty())
            <div class="py-16 text-center space-y-3">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-zinc-100 text-zinc-400 flex items-center justify-center">
                    <i data-lucide="flame" class="w-7 h-7"></i>
                </div>
                <h3 class="text-base font-bold text-zinc-800">Aún no hay librerías en tendencia en esta categoría</h3>
                <p class="text-xs text-zinc-400">Prueba seleccionando otra categoría o explora el catálogo completo.</p>
                <a href="{{ route('marketplace.index') }}" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-[#8be836] text-zinc-950 font-black text-xs">
                    Ver Todo el Catálogo
                </a>
            </div>
        @else
            <div class="space-y-2">
                @foreach($trendingProducts as $index => $product)
                    @php
                        $rankNumber = $startRank + $index + 1;
                        $discount = $product->getActiveDiscount($currentUser);
                        $finalPrice = $discount ? (float) $discount['final_price'] : (float) $product->price;
                    @endphp
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 p-3.5 rounded-2xl border border-zinc-100 hover:bg-zinc-50 transition-colors">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <span class="w-8 text-center font-black text-sm {{ $rankNumber <= 3 ? 'text-zinc-950' : 'text-zinc-400' }}">
                                #{{ $rankNumber }}
                            </span>

                            @php
                                $rowPreviewType = $product->quick_preview_type;
                                $rowPreviewUrl = $product->quick_preview_url;
                            @endphp
                            <div class="w-12 h-12 rounded-xl overflow-hidden bg-zinc-900 flex-shrink-0 relative group/thumb">
                                <img src="{{ $product->cover_url }}" alt="{{ $product->title }}" class="w-full h-full object-cover" onerror="this.style.opacity='0';">
                                @if($rowPreviewType && $rowPreviewUrl)
                                    <button
                                        type="button"
                                        onclick='window.openMediaPreview({!! \App\Support\MediaPreview::jsonPayload($rowPreviewUrl, $rowPreviewType, $product->title, $product->user->name ?? "edenti", $product->cover_url, route("marketplace.show", $product)) !!})'
                                        class="absolute inset-0 bg-black/55 text-white flex items-center justify-center opacity-100 md:opacity-0 group-hover/thumb:opacity-100 transition-opacity cursor-pointer"
                                        title="{{ \App\Support\MediaPreview::label($rowPreviewType) }}"
                                    >
                                        @if($rowPreviewType === 'image')
                                            <i data-lucide="maximize-2" class="w-4 h-4 text-[#8be836]"></i>
                                        @else
                                            <i data-lucide="play" class="w-4 h-4 fill-current text-[#8be836]"></i>
                                        @endif
                                    </button>
                                @endif
                            </div>

                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <a href="{{ route('marketplace.show', $product) }}" class="font-extrabold text-sm text-zinc-950 capitalize hover:underline truncate">
                                        {{ $product->title }}
                                    </a>
                                    <span class="px-2 py-0.5 rounded-full bg-zinc-100 text-zinc-600 text-[10px] font-bold">
                                        {{ $product->category->name ?? 'General' }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-3 text-[11px] text-zinc-400 mt-0.5">
                                    @if($product->user)
                                        <a href="{{ $product->user->profile_url }}" class="hover:underline font-semibold text-zinc-500 inline-flex items-center gap-1">
                                            <span>{{ $product->user->name }}</span>
                                            @if($product->user->isVerified())
                                                <x-verified-badge size="w-3 h-3" />
                                            @endif
                                        </a>
                                        <span>•</span>
                                    @endif
                                    <span>{{ $product->sales_count }} ventas</span>
                                    <span>•</span>
                                    <span>{{ $product->items_count }} ítems</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2.5 flex-shrink-0">
                            <x-like-button
                                :url="route('products.like', $product)"
                                :liked="$product->isLikedBy($currentUser)"
                                :count="$product->likes_count"
                                size="sm"
                            />
                            <x-save-button
                                :product-id="$product->id"
                                :url="route('products.save', $product)"
                                :saved="$product->isSavedBy($currentUser)"
                                :count="$product->saves_count"
                                size="sm"
                            />

                            <div class="text-right min-w-[68px]">
                                @if($discount)
                                    <span class="text-[10px] text-zinc-400 line-through block">${{ number_format($product->price, 0) }}</span>
                                @endif
                                <span class="font-black text-sm text-zinc-950">
                                    ${{ number_format($finalPrice, $finalPrice == floor($finalPrice) ? 0 : 2) }}
                                </span>
                            </div>

                            <a
                                href="{{ route('marketplace.show', $product) }}"
                                class="tooltip tooltip-top w-8 h-8 rounded-full bg-zinc-900 hover:bg-black text-white inline-flex items-center justify-center flex-shrink-0 transition-all hover:scale-105"
                                data-tip="{{ __('Ver Pack') }}"
                                aria-label="{{ __('Ver Pack') }}"
                            >
                                <i data-lucide="eye" class="w-4 h-4"></i>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            @if($trendingProducts->hasPages())
                <div class="pt-4">
                    {{ $trendingProducts->links() }}
                </div>
            @endif
        @endif
    </div>

</div>
@endsection
