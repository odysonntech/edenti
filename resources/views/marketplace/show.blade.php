@extends('layouts.edenti')

@section('content')
@php
    $currentUser = auth()->user();
    $activeDiscount = $product->getActiveDiscount($currentUser);
    $priceAfterPromo = $activeDiscount ? (float) $activeDiscount['final_price'] : (float) $product->price;
    $activeDiscountAmount = $activeDiscount ? (float) $activeDiscount['amount'] : 0.0;
    $activeDiscountLabel = $activeDiscount ? $activeDiscount['label'] : '';
    $activeDiscountBadge = $activeDiscount ? $activeDiscount['badge'] : '';
    $completePackInfo = $product->getCompleteThePackCredit($currentUser);
    $bundleCreditAmount = $completePackInfo['eligible'] ? round(min($priceAfterPromo, (float) $completePackInfo['credit_amount']), 2) : 0.0;
    $effectivePrice = max(0.0, round($priceAfterPromo - $bundleCreditAmount, 2));
@endphp
<div 
    data-edenti-product-id="{{ $product->id }}"
    x-data="{ 
        showModal: false, 
        showBuyItemModal: false,
        buyItemId: null,
        buyItemTitle: '',
        buyItemOriginalPrice: 0,
        buyItemDiscountAmount: 0,
        buyItemDiscountLabel: '',
        buyItemUrl: '',
        openBuyItem(id, title, originalPrice, discountAmount, discountLabel, url) {
            this.buyItemId = id;
            this.buyItemTitle = title;
            this.buyItemOriginalPrice = parseFloat(originalPrice);
            this.buyItemDiscountAmount = parseFloat(discountAmount || 0);
            this.buyItemDiscountLabel = discountLabel || '';
            this.buyItemUrl = url;
            this.showBuyItemModal = true;
        },
        get itemFinalPrice() {
            return Math.max(0, this.buyItemOriginalPrice - this.buyItemDiscountAmount);
        },
        showClaimModal: false,
        claimItemId: '',
        claimItemTitle: '',
        productPrice: {{ (float) $product->price }},
        discountAmount: {{ $activeDiscountAmount }},
        discountLabel: {{ Js::from($activeDiscountLabel) }},
        bundleCreditAmount: {{ $bundleCreditAmount }},
        bundleItemsOwned: {{ (int) ($completePackInfo['items_owned'] ?? 0) }},
        userBalance: {{ $currentUser ? (float) $currentUser->getWallet()->balance : 0 }},
        openClaim(itemId = '', itemTitle = '') {
            this.claimItemId = itemId;
            this.claimItemTitle = itemTitle;
            this.showClaimModal = true;
        },
        get finalPrice() {
            return Math.max(0, this.productPrice - this.discountAmount - this.bundleCreditAmount);
        }
    }" 
    class="bg-white rounded-[32px] p-6 md:p-10 border border-zinc-200/80 max-w-5xl mx-auto relative space-y-8"
>
    
    <!-- Top Navigation & Badges -->
    <div class="flex items-center justify-between flex-wrap gap-3">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-xs font-bold text-zinc-600 hover:text-zinc-950 transition-colors">
            {{ __('← Volver al Marketplace') }}
        </a>

        <div class="flex items-center gap-2">
            @if($product->isBlocked())
                <span class="px-3.5 py-1 rounded-full bg-red-100 text-red-700 text-xs font-black uppercase tracking-wider border border-red-200">
                    Bloqueado por Moderación
                </span>
            @elseif($product->isHidden())
                <span class="px-3.5 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-bold border border-amber-200">
                    Librería Oculta
                </span>
            @endif

            @if($isOwner)
                <span class="px-3 py-1 rounded-full bg-zinc-100 text-zinc-800 text-xs font-bold border border-zinc-200">
                    Eres el creador
                </span>
            @endif

            <!-- Botón Me Gusta de la Librería -->
            <x-like-button
                :url="route('products.like', $product)"
                :liked="$product->isLikedBy($currentUser)"
                :count="$product->likes_count"
                size="md"
                :show-label="true"
            />

            <!-- Botón Guardar (Bookmark) en tiempo real -->
            <x-save-button
                :product-id="$product->id"
                :url="route('products.save', $product)"
                :saved="$isSaved ?? false"
                :count="$savesCount ?? 0"
                size="md"
                :show-label="true"
            />

            {{-- Botón Reclamar Derechos de Autor (Deshabilitado temporalmente)
            <button 
                type="button" 
                @click="openClaim('', 'Toda la Librería')"
                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-zinc-500 hover:text-red-600 hover:bg-red-50 text-xs font-bold transition-colors cursor-pointer border border-zinc-200"
                title="Reportar infracción de derechos de autor (DMCA)"
            >
                <i data-lucide="scale" class="w-3.5 h-3.5"></i> Reclamar Derechos
            </button>
            --}}
        </div>
    </div>

    <!-- Alertas de Sesión / Moderación -->
    @if(session('status'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
            {{ session('status') }}
        </div>
    @endif

    @if($product->isBlocked())
        <div class="p-5 rounded-2xl bg-red-50 border border-red-200 text-red-900 space-y-1.5">
            <h3 class="font-black text-sm uppercase tracking-wider text-red-700 flex items-center gap-2">
                <i data-lucide="alert-triangle" class="w-4 h-4"></i> Esta librería se encuentra bloqueada por moderación
            </h3>
            <p class="text-xs text-red-800">
                {{ $product->moderation_reason ?? 'El contenido ha sido inhabilitado temporal o permanentemente debido a una reclamación de derechos o reporte de moderación.' }}
            </p>
            @if($isOwner)
                <p class="text-[11px] text-red-600 font-semibold">
                    Como propietario, puedes contactar al soporte de edenti o revisar las reclamaciones asociadas.
                </p>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-start">
        
        <!-- Portada y Preview Principal -->
        <div class="md:col-span-5 space-y-4">
            <div class="aspect-square rounded-[28px] overflow-hidden bg-black border border-zinc-100 relative group">
                <img src="{{ $product->cover_url }}" alt="{{ $product->title }}" class="w-full h-full object-cover group-hover:scale-[1.02] transition-transform duration-300">
                <button
                    type="button"
                    onclick='window.openMediaPreview({!! \App\Support\MediaPreview::jsonPayload($product->cover_url, "image", $product->title, $product->user->name ?? "edenti") !!})'
                    class="absolute bottom-3.5 right-3.5 px-3 py-1.5 rounded-full bg-black/75 hover:bg-black text-white text-[11px] font-bold inline-flex items-center gap-1.5 opacity-90 group-hover:opacity-100 transition-opacity cursor-pointer border border-white/15"
                    title="Ampliar portada"
                >
                    <i data-lucide="maximize-2" class="w-3.5 h-3.5 text-[#8be836]"></i>
                    <span>Ampliar</span>
                </button>
            </div>

            <!-- Reproductor / Visor de Preview Principal (Audio, Video o Imagen) -->
            @if($product->preview_file_path && $product->preview_url)
                <x-media-preview
                    variant="full"
                    :src="$product->preview_url"
                    :type="$product->preview_type"
                    :title="$product->title"
                    :subtitle="$product->user->name ?? 'edenti'"
                    :poster="$product->cover_url"
                />
            @endif
        </div>

        <!-- Información y Compra -->
        <div class="md:col-span-7 space-y-6">
            <div>
                <div class="flex items-center gap-2 flex-wrap mb-2">
                    <span class="inline-block px-3.5 py-1 rounded-full bg-zinc-100 text-xs font-bold text-zinc-700">
                        {{ $product->category->name }}
                    </span>
                    @if($product->subcategory)
                        <span class="inline-block px-3 py-1 rounded-full bg-[#8be836]/20 text-zinc-900 text-xs font-bold">
                            {{ $product->subcategory->name }}
                        </span>
                    @endif
                    <span class="inline-block px-3 py-1 rounded-full bg-zinc-100 text-xs font-semibold text-zinc-500">
                        {{ $product->type_label }}
                    </span>
                </div>
                <h1 class="text-3xl md:text-4xl font-black text-zinc-950 capitalize tracking-tight">
                    {{ $product->title }}
                </h1>
                <p class="text-sm font-semibold text-zinc-500 mt-1 flex items-center gap-1.5">
                    <span>{{ __('Publicado por:') }}</span>
                    <a href="{{ $product->user->profile_url }}" class="inline-flex items-center gap-1 text-zinc-900 font-bold hover:underline">
                        <span>{{ $product->user->name }}</span>
                        @if($product->user->isVerified())
                            <x-verified-badge size="w-4 h-4" />
                        @endif
                    </a>
                </p>
            </div>

            <!-- Caja de Precio y Saldo -->
            @php
                $itemsSum = (float) $product->items->sum('price');
                $packSavings = $itemsSum > $effectivePrice ? $itemsSum - $effectivePrice : 0;
            @endphp
            <div class="p-6 rounded-[28px] bg-[#f5f8f3] border border-[#d6ebd0] space-y-3">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                    <div>
                        <div class="text-xs font-bold text-zinc-500 uppercase tracking-wider">
                            {{ $bundleCreditAmount > 0 ? __('Completa el Pack (Descuento aplicado)') : __('Precio de la Librería Completa') }}
                        </div>
                        <div class="flex items-baseline gap-2 flex-wrap">
                            <span class="text-4xl font-black text-zinc-950">${{ number_format($effectivePrice, 2) }}</span>
                            @if($activeDiscount || $bundleCreditAmount > 0)
                                <span class="text-base font-bold text-zinc-400 line-through">${{ number_format($product->price, 2) }}</span>
                                @if($activeDiscount)
                                    <span class="px-2.5 py-0.5 rounded-full bg-[#8be836] text-zinc-950 text-xs font-black uppercase tracking-wider">
                                        {{ $activeDiscountBadge }}
                                    </span>
                                @endif
                                @if($bundleCreditAmount > 0)
                                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30 text-xs font-black uppercase tracking-wider">
                                        {{ __('Completa el Pack') }} -${{ number_format($bundleCreditAmount, 2) }}
                                    </span>
                                @endif
                            @elseif($packSavings > 0)
                                <span class="text-sm font-bold text-zinc-400 line-through">${{ number_format($itemsSum, 2) }}</span>
                            @endif
                        </div>
                    </div>

                    @auth
                        <div class="text-right">
                            <div class="text-xs text-zinc-500 font-medium">Tu saldo disponible:</div>
                            <div class="text-base font-bold text-zinc-900">${{ number_format(auth()->user()->getWallet()->balance, 2) }}</div>
                        </div>
                    @endauth
                </div>

                @if($bundleCreditAmount > 0)
                    <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-2xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-800 dark:text-emerald-300 text-[11px] font-black">
                        <i data-lucide="gift" class="w-3.5 h-3.5 flex-shrink-0"></i>
                        <span>{{ __('Ya adquiriste :count ítem(s) de esta librería: descontamos $:amount automáticamente de tu compra del pack.', ['count' => $completePackInfo['items_owned'], 'amount' => number_format($bundleCreditAmount, 2)]) }}</span>
                    </div>
                @endif

                @if($activeDiscount)
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] font-black">
                        <i data-lucide="percent" class="w-3.5 h-3.5"></i>
                        <span>Oferta activa: {{ $activeDiscountLabel }} (Ahorras ${{ number_format($activeDiscountAmount, 2) }} automáticamente)</span>
                    </div>
                @endif

                @if($packSavings > 0)
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#8be836]/25 border border-[#8be836]/40 text-zinc-900 text-[11px] font-black">
                        <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                        <span>Ahorras ${{ number_format($packSavings, 2) }} adquiriendo el paquete completo (Suma de ítems: ${{ number_format($itemsSum, 2) }})</span>
                    </div>
                @endif
            </div>

            <!-- Botones de Acción -->
            <div class="pt-1">
                @if($product->isBlocked())
                    <div class="p-4 rounded-2xl bg-zinc-100 text-zinc-600 text-xs font-bold text-center">
                        La adquisición de este recurso se encuentra suspendida temporalmente por moderación.
                    </div>
                @else
                    @auth
                        @if($hasPurchased || $isOwner || auth()->user()->isAdmin())
                            <div class="space-y-3">
                                <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2">
                                    <i data-lucide="check-circle-2" class="w-5 h-5 text-emerald-600 flex-shrink-0"></i>
                                    <span>Tienes acceso completo a todos los ítems de esta librería. Puedes descargarlos abajo.</span>
                                </div>
                            </div>
                        @else
                            @if(auth()->user()->getWallet()->balance >= $effectivePrice)
                                <button 
                                    type="button" 
                                    @click="showModal = true"
                                    class="inline-flex items-center justify-center gap-2 w-full py-4 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-base transition-transform hover:scale-[1.01] cursor-pointer"
                                >
                                    {{ $bundleCreditAmount > 0 ? __('Completar Pack con Crédito') : __('Adquirir Librería Completa con Crédito') }} (${{ number_format($effectivePrice, 2) }})
                                </button>
                            @else
                                <div class="space-y-3">
                                    <a href="{{ route('wallet.index') }}" class="inline-flex items-center justify-center gap-2 w-full py-4 rounded-full bg-zinc-900 hover:bg-black text-white font-bold text-base">
                                        {{ __('Recargar Crédito') }} (${{ number_format($effectivePrice - auth()->user()->getWallet()->balance, 2) }} {{ __('faltantes') }})
                                    </a>
                                    <p class="text-center text-xs text-zinc-500">
                                        {{ __('Saldo insuficiente. Recarga fácilmente para adquirir todos los ítems de esta colección.') }}
                                    </p>
                                </div>
                            @endif
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="inline-flex items-center justify-center gap-2 w-full py-4 rounded-full bg-zinc-900 hover:bg-black text-white font-bold text-base">
                            {{ __('Inicia sesión para adquirir esta librería') }}
                        </a>
                    @endauth
                @endif
            </div>

            <!-- Ficha Técnica -->
            <div class="border-t border-zinc-100 pt-6 space-y-4">
                <h3 class="text-xs font-bold text-zinc-900 uppercase tracking-wider">Detalles de la Colección</h3>
                
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div class="p-3.5 rounded-2xl bg-zinc-50">
                        <span class="text-xs text-zinc-400 block font-semibold">Ítems Incluidos</span>
                        <span class="font-extrabold text-zinc-900">{{ $product->items->count() }} ítems</span>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-zinc-50">
                        <span class="text-xs text-zinc-400 block font-semibold">Almacenamiento</span>
                        <span class="font-extrabold text-zinc-900 capitalize">{{ $product->disk === 'spaces' ? 'DigitalOcean Spaces' : 'Servidor Seguro' }}</span>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-zinc-50">
                        <span class="text-xs text-zinc-400 block font-semibold">Ventas realizadas</span>
                        <span class="font-extrabold text-zinc-900">{{ $product->sales_count }}</span>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-zinc-50">
                        <span class="text-xs text-zinc-400 block font-semibold">Licencia</span>
                        <span class="font-extrabold text-zinc-900">Uso Creativo / Comercial</span>
                    </div>
                </div>

                @if($product->description)
                    <div class="pt-2">
                        <span class="text-xs text-zinc-400 block font-semibold mb-1">Descripción:</span>
                        <p class="text-sm text-zinc-700 leading-relaxed">{{ $product->description }}</p>
                    </div>
                @endif
            </div>

        </div>

    </div>

    <!-- SECCIÓN: ÍTEMS DE LA LIBRERÍA (Con reproductor y descargas individuales) -->
    <div class="border-t border-zinc-200/80 pt-8 space-y-5">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-black text-zinc-950">Ítems que componen esta Librería</h2>
                <p class="text-xs text-zinc-500">Explora o descarga los elementos incluidos en este paquete.</p>
            </div>
            <span class="px-3 py-1 rounded-full bg-zinc-100 text-zinc-700 font-bold text-xs">
                {{ $product->items->count() }} ítems
            </span>
        </div>

        @if($product->items->isEmpty())
            <div class="p-8 text-center text-zinc-400 text-xs rounded-2xl bg-zinc-50 border border-zinc-100">
                Esta librería no tiene ítems individuales configurados.
            </div>
        @else
            <div class="space-y-3">
                @foreach($product->items as $index => $item)
                    <div class="p-4 rounded-2xl border {{ $item->isBlocked() ? 'border-red-200 bg-red-50/40' : 'border-zinc-200/80 bg-zinc-50/80' }} flex flex-col md:flex-row items-start md:items-center justify-between gap-4 transition-all">
                        
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-8 h-8 rounded-full bg-zinc-200 text-zinc-700 font-black text-xs inline-flex items-center justify-center flex-shrink-0">
                                {{ $index + 1 }}
                            </span>

                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h4 class="font-extrabold text-sm text-zinc-900 truncate">{{ $item->title }}</h4>
                                    <span class="px-2 py-0.5 rounded-full bg-zinc-200/70 text-zinc-700 text-[10px] font-bold">
                                        {{ $item->type_label }}
                                    </span>
                                    @if($item->isBlocked())
                                        <span class="badge badge-error badge-sm text-[10px] font-black uppercase text-white">Bloqueado</span>
                                    @endif
                                </div>
                                
                                <div class="text-[11px] text-zinc-500 flex items-center gap-3 mt-0.5">
                                    <span>Tamaño: <strong class="text-zinc-700 font-mono">{{ $item->formatted_size }}</strong></span>
                                    @if($item->file_name)
                                        <span>• Archivo: <strong class="text-zinc-700">{{ $item->file_name }}</strong></span>
                                    @endif
                                </div>

                                @if($item->isBlocked() && $item->moderation_reason)
                                    <p class="text-[11px] text-red-600 font-semibold mt-1">
                                        Motivo del bloqueo: {{ $item->moderation_reason }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        <!-- Preview Multimedia del Ítem (Audio, Video o Imagen) -->
                        @if($item->preview_file_path && $item->preview_url && !$item->isBlocked())
                            <div class="flex-shrink-0 w-full md:w-auto">
                                <x-media-preview
                                    variant="compact"
                                    :src="$item->preview_url"
                                    :type="$item->preview_type"
                                    :title="$item->title"
                                    :subtitle="$product->title"
                                    :poster="$product->cover_url"
                                />
                            </div>
                        @endif

                        <!-- Botones de Descarga o Compra Individual -->
                        <div class="flex items-center gap-3 flex-shrink-0 w-full md:w-auto justify-end">
                            @php
                                $itemDiscount = $item->getActiveDiscount($currentUser);
                                $itemEffectivePrice = $itemDiscount ? (float) $itemDiscount['final_price'] : (float) $item->price;
                                $itemDiscountAmount = $itemDiscount ? (float) $itemDiscount['amount'] : 0.0;
                                $itemDiscountLabel = $itemDiscount ? $itemDiscount['label'] : '';
                                $canDownloadItem = $hasPurchased || $isOwner || (auth()->check() && (auth()->user()->isAdmin() || in_array($item->id, $purchasedItemIds ?? [], true)));
                            @endphp
                            <!-- Me gusta y Guardado del ítem -->
                            <div class="flex items-center gap-1.5">
                                <x-like-button
                                    :url="route('items.like', $item)"
                                    :liked="$item->isLikedBy($currentUser)"
                                    :count="$item->likes_count"
                                    size="sm"
                                />
                                <x-save-button
                                    :item-id="$item->id"
                                    :url="route('items.save', $item)"
                                    :saved="$item->isSavedBy($currentUser)"
                                    :count="$item->saves_count"
                                    size="sm"
                                />
                            </div>

                            <!-- Precio del ítem -->
                            <div class="text-right">
                                <span class="text-[10px] font-bold text-zinc-400 uppercase block">Precio</span>
                                <div class="flex items-center justify-end gap-1.5">
                                    @if($itemDiscount)
                                        <span class="px-1.5 py-0.5 rounded-full bg-[#8be836] text-zinc-950 text-[9px] font-black">{{ $itemDiscount['badge'] }}</span>
                                        <span class="text-[11px] font-semibold text-zinc-400 line-through">${{ number_format($item->price, 2) }}</span>
                                    @endif
                                    <span class="font-extrabold text-xs text-zinc-900">${{ number_format($itemEffectivePrice, 2) }}</span>
                                </div>
                            </div>

                            @if($canDownloadItem)
                                @if($item->isBlocked())
                                    <span class="text-xs text-red-500 font-bold italic">No disponible para descarga</span>
                                @else
                                    <a 
                                        href="{{ route('purchase.download-item', $item) }}" 
                                        class="px-4 py-2 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs transition-all inline-flex items-center gap-1.5"
                                    >
                                        <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                        Descargar
                                    </a>
                                @endif
                            @else
                                @if(!$item->isBlocked() && !$product->isBlocked())
                                    @auth
                                        <button 
                                            type="button" 
                                            @click="openBuyItem({{ $item->id }}, {{ Js::from($item->title) }}, {{ (float) $item->price }}, {{ $itemDiscountAmount }}, {{ Js::from($itemDiscountLabel) }}, '{{ route('purchase.buy-item', $item) }}')"
                                            class="px-4 py-2 rounded-full bg-zinc-900 hover:bg-black text-white font-bold text-xs transition-all inline-flex items-center gap-1.5 cursor-pointer"
                                        >
                                            <i data-lucide="shopping-bag" class="w-3.5 h-3.5 text-[#8be836]"></i>
                                            Comprar Ítem
                                        </button>
                                    @else
                                        <a 
                                            href="{{ route('login') }}" 
                                            class="px-3.5 py-1.5 rounded-full bg-zinc-200/80 hover:bg-zinc-300 text-zinc-800 font-bold text-xs transition-colors"
                                        >
                                            Comprar Ítem
                                        </a>
                                    @endauth
                                @else
                                    <span class="text-xs text-red-500 font-semibold italic">Bloqueado</span>
                                @endif
                            @endif

                            {{-- Botón para reclamar derechos sobre este ítem específico (Deshabilitado temporalmente)
                            <button 
                                type="button" 
                                @click="openClaim({{ $item->id }}, '{{ addslashes($item->title) }}')"
                                class="text-zinc-400 hover:text-red-600 text-xs p-1.5 cursor-pointer"
                                title="Reportar infracción en este ítem"
                            >
                                <i data-lucide="scale" class="w-4 h-4"></i>
                            </button>
                            --}}
                        </div>

                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- SECCIÓN DE COMENTARIOS Y RESEÑAS EN TIEMPO REAL (APINATOR) -->
    @php
        $initialComments = $product->comments->map(function ($c) use ($verifiedBuyerIds, $product, $currentUser) {
            return [
                'id' => $c->id,
                'body' => $c->body,
                'rating' => $c->rating,
                'verified_buyer' => in_array($c->user_id, $verifiedBuyerIds ?? [], true),
                'created_at_human' => $c->created_at?->diffForHumans() ?? '',
                'can_delete' => $currentUser && ($currentUser->id === $c->user_id || $currentUser->id === $product->user_id || $currentUser->isAdmin()),
                'user' => [
                    'id' => $c->user?->id,
                    'name' => $c->user?->name ?? 'Usuario',
                    'username' => $c->user?->username,
                    'avatar_url' => $c->user?->avatar_url ?? 'https://ui-avatars.com/api/?name=User',
                    'profile_url' => $c->user?->profile_url ?? '#',
                    'is_verified' => (bool) ($c->user?->is_verified ?? false),
                ],
            ];
        })->values();
    @endphp
    <div
        id="comments-section"
        x-data="{
            comments: @js($initialComments),
            body: '',
            rating: 0,
            busy: false,
            errorMsg: '',
            currentUserId: @js($currentUser?->id),
            productOwnerId: {{ (int) $product->user_id }},
            isAdmin: {{ ($isAdmin ?? false) ? 'true' : 'false' }},
            canDeleteComment(c) {
                if (!this.currentUserId) return false;
                return Number(c.user?.id) === Number(this.currentUserId)
                    || Number(this.productOwnerId) === Number(this.currentUserId)
                    || this.isAdmin;
            },
            addRealtimeComment(payload) {
                if (!payload || Number(payload.product_id) !== {{ (int) $product->id }}) return;
                if (this.comments.some(c => Number(c.id) === Number(payload.id))) return;
                this.comments.unshift({
                    ...payload,
                    can_delete: this.canDeleteComment(payload),
                });
                this.$nextTick(() => { if (window.createIcons) window.createIcons(); });
            },
            removeRealtimeComment(payload) {
                if (!payload || Number(payload.product_id) !== {{ (int) $product->id }}) return;
                this.comments = this.comments.filter(c => Number(c.id) !== Number(payload.id));
            },
            async submitComment() {
                if (!this.body.trim() || this.busy) return;
                this.busy = true;
                this.errorMsg = '';
                try {
                    const res = await fetch('{{ route('products.comments.store', $product) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            body: this.body,
                            rating: this.rating > 0 ? this.rating : null
                        })
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.success) {
                        this.errorMsg = data.message || '{{ __('No se pudo publicar tu comentario.') }}';
                        return;
                    }
                    this.addRealtimeComment(data.comment);
                    this.body = '';
                    this.rating = 0;
                } catch (e) {
                    this.errorMsg = '{{ __('Error de red al enviar el comentario.') }}';
                } finally {
                    this.busy = false;
                }
            },
            async deleteComment(id) {
                if (!confirm('{{ __('¿Eliminar este comentario?') }}')) return;
                const res = await fetch('/comments/' + id, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });
                if (res.ok) {
                    this.comments = this.comments.filter(c => Number(c.id) !== Number(id));
                }
            }
        }"
        @edenti-comment-created.window="addRealtimeComment($event.detail)"
        @edenti-comment-deleted.window="removeRealtimeComment($event.detail)"
        class="border-t border-zinc-100 pt-8 space-y-6"
    >
        <div class="flex items-center justify-between flex-wrap gap-3">
            <div>
                <h2 class="text-xl font-black text-zinc-950 tracking-tight flex items-center gap-2">
                    <i data-lucide="message-square" class="w-5 h-5 text-[#6fae2b]"></i>
                    <span>{{ __('Comentarios y Reseñas') }}</span>
                    <span class="px-2.5 py-0.5 rounded-full bg-zinc-100 text-zinc-700 text-xs font-extrabold" x-text="comments.length">{{ $product->comments->count() }}</span>
                </h2>
                <p class="text-xs text-zinc-500 mt-0.5">
                    @if($averageRating)
                        {{ __('Calificación promedio:') }} <strong class="text-zinc-900">{{ number_format($averageRating, 1) }} ★</strong> ({{ $ratingsCount }} {{ __('reseñas') }})
                    @else
                        {{ __('Comparte tu opinión o haz preguntas al creador en tiempo real.') }}
                    @endif
                </p>
            </div>
        </div>

        @auth
            <form @submit.prevent="submitComment()" class="p-5 rounded-3xl bg-zinc-50 border border-zinc-200/80 space-y-3">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <span class="text-xs font-bold text-zinc-700">{{ __('Escribe un comentario o reseña') }}</span>
                    <div class="flex items-center gap-1">
                        <span class="text-[11px] text-zinc-400 mr-1">{{ __('Calificación (opcional):') }}</span>
                        <template x-for="star in [1,2,3,4,5]" :key="star">
                            <button
                                type="button"
                                @click="rating = (rating === star ? 0 : star)"
                                class="text-lg leading-none cursor-pointer transition-transform hover:scale-110"
                                :class="star <= rating ? 'text-amber-400' : 'text-zinc-300'"
                            >★</button>
                        </template>
                    </div>
                </div>
                <textarea
                    x-model="body"
                    rows="3"
                    maxlength="1500"
                    required
                    placeholder="{{ __('¿Qué te pareció esta librería? Comparte tu experiencia o dudas...') }}"
                    class="w-full rounded-2xl bg-white border border-zinc-200 px-4 py-3 text-xs font-medium text-zinc-800 focus:outline-none focus:ring-2 focus:ring-[#8be836]"
                ></textarea>
                <p x-show="errorMsg" x-text="errorMsg" class="text-xs font-bold text-red-600"></p>
                <div class="flex justify-end">
                    <button
                        type="submit"
                        :disabled="busy || !body.trim()"
                        class="px-5 py-2.5 rounded-full bg-[#8be836] hover:bg-[#7bd12e] disabled:opacity-50 text-zinc-950 font-black text-xs transition-all inline-flex items-center gap-1.5 cursor-pointer"
                    >
                        <i data-lucide="send" class="w-3.5 h-3.5"></i>
                        <span x-text="busy ? '{{ __('Publicando...') }}' : '{{ __('Publicar Comentario') }}'"></span>
                    </button>
                </div>
            </form>
        @else
            <div class="p-5 rounded-3xl bg-zinc-50 border border-zinc-200/80 flex items-center justify-between gap-4 flex-wrap">
                <span class="text-xs font-semibold text-zinc-600">{{ __('Inicia sesión para dejar un comentario o calificación en esta librería.') }}</span>
                <a href="{{ route('login') }}" class="px-4 py-2 rounded-full bg-zinc-900 text-white text-xs font-bold hover:bg-black">{{ __('Iniciar Sesión') }}</a>
            </div>
        @endauth

        <div class="space-y-3">
            <template x-if="comments.length === 0">
                <div class="p-8 rounded-2xl bg-zinc-50 border border-zinc-100 text-center text-xs text-zinc-400">
                    {{ __('Aún no hay comentarios. ¡Sé el primero en opinar!') }}
                </div>
            </template>

            <template x-for="comment in comments" :key="comment.id">
                <div class="p-4 rounded-2xl border border-zinc-200/70 bg-white flex items-start gap-3.5">
                    <a :href="comment.user?.profile_url || '#'" class="w-10 h-10 rounded-full overflow-hidden flex-shrink-0 border border-zinc-200">
                        <img :src="comment.user?.avatar_url" :alt="comment.user?.name" class="w-full h-full object-cover">
                    </a>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <div class="flex items-center gap-2 flex-wrap">
                                <a :href="comment.user?.profile_url || '#'" class="text-xs font-black text-zinc-950 hover:underline" x-text="comment.user?.name"></a>
                                <template x-if="comment.verified_buyer">
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">
                                        {{ __('Comprador verificado') }}
                                    </span>
                                </template>
                                <template x-if="comment.rating">
                                    <span class="text-xs font-black text-amber-500" x-text="'★'.repeat(comment.rating)"></span>
                                </template>
                                <span class="text-[11px] text-zinc-400" x-text="comment.created_at_human"></span>
                            </div>
                            <template x-if="comment.can_delete">
                                <button
                                    type="button"
                                    @click="deleteComment(comment.id)"
                                    class="text-[11px] font-bold text-zinc-400 hover:text-red-600 cursor-pointer"
                                >
                                    {{ __('Eliminar') }}
                                </button>
                            </template>
                        </div>
                        <p class="text-xs text-zinc-700 mt-1.5 leading-relaxed whitespace-pre-line" x-text="comment.body"></p>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- MODAL DE COMPRA CON SALDO Y DESCUENTO AUTOMÁTICO (Alpine.js) -->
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
                <h3 class="text-xl font-black text-zinc-950 capitalize truncate">{{ $product->title }}</h3>
                <p class="text-xs text-zinc-400 mt-1">El monto será debitado de tu saldo en edenti.</p>
            </div>

            <!-- Resumen Financiero -->
            <div class="bg-zinc-50 border border-zinc-200/80 rounded-2xl p-4 space-y-2 text-xs">
                <div class="flex justify-between items-center text-zinc-600">
                    <span>Precio del recurso:</span>
                    <span class="font-extrabold text-sm text-zinc-950">${{ number_format($product->price, 2) }}</span>
                </div>
                <template x-if="discountAmount > 0">
                    <div class="flex justify-between items-center text-emerald-600 font-bold">
                        <span x-text="discountLabel ? 'Descuento (' + discountLabel + '):' : 'Descuento automático:'"></span>
                        <span x-text="'-$' + discountAmount.toFixed(2)"></span>
                    </div>
                </template>
                <template x-if="bundleCreditAmount > 0">
                    <div class="flex justify-between items-center text-emerald-600 font-bold">
                        <span x-text="'{{ __('Completa el Pack') }} (' + bundleItemsOwned + ' {{ __('ítem(s) previos') }}):'"></span>
                        <span x-text="'-$' + bundleCreditAmount.toFixed(2)"></span>
                    </div>
                </template>
                <div class="flex justify-between items-center text-zinc-900 font-black border-t border-zinc-200 pt-2">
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
                <form action="{{ route('purchase.buy', $product) }}" method="POST" class="space-y-2">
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
                    <div class="p-3 bg-red-50 border border-red-200 text-red-700 text-xs rounded-xl font-medium text-center">
                        No tienes saldo suficiente para adquirir este recurso.
                    </div>
                    <a href="{{ route('wallet.index') }}" class="block text-center w-full py-3.5 rounded-full bg-zinc-900 hover:bg-black text-white font-bold text-sm">
                        Ir a Recargar Saldo →
                    </a>
                </div>
            </template>
        </div>
    </div>

    <!-- MODAL DE COMPRA INDIVIDUAL DE ÍTEM (Alpine.js) -->
    <div 
        x-show="showBuyItemModal" 
        x-cloak 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
        style="display: none;"
    >
        <div 
            @click.away="showBuyItemModal = false"
            x-show="showBuyItemModal"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            class="bg-white rounded-[32px] p-6 md:p-8 max-w-md w-full border border-zinc-200/80 text-zinc-900 space-y-5"
        >
            <div class="flex items-center justify-between">
                <span class="inline-block px-3 py-1 rounded-full bg-[#8be836]/20 text-[#5a9c1e] text-[11px] font-black uppercase tracking-wider">
                    Comprar Ítem Individual
                </span>
                <button type="button" @click="showBuyItemModal = false" class="text-zinc-400 hover:text-zinc-900 p-1 inline-flex items-center cursor-pointer" aria-label="Cerrar"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>

            <div>
                <h3 class="text-xl font-black text-zinc-950 capitalize truncate" x-text="buyItemTitle"></h3>
                <p class="text-xs text-zinc-400 mt-1">Librería: <strong class="text-zinc-700">{{ $product->title }}</strong></p>
                <p class="text-xs text-zinc-400">El monto será debitado de tu saldo en edenti y tendrás acceso inmediato para descargarlo.</p>
            </div>

            <!-- Resumen Financiero del Ítem -->
            <div class="bg-zinc-50 border border-zinc-200/80 rounded-2xl p-4 space-y-2 text-xs">
                <div class="flex justify-between items-center text-zinc-600">
                    <span>Precio del ítem:</span>
                    <span class="font-extrabold text-sm text-zinc-950" x-text="'$' + buyItemOriginalPrice.toFixed(2)"></span>
                </div>
                <template x-if="buyItemDiscountAmount > 0">
                    <div class="flex justify-between items-center text-emerald-600 font-bold">
                        <span x-text="buyItemDiscountLabel ? 'Descuento (' + buyItemDiscountLabel + '):' : 'Descuento automático:'"></span>
                        <span x-text="'-$' + buyItemDiscountAmount.toFixed(2)"></span>
                    </div>
                </template>
                <div class="flex justify-between items-center text-zinc-900 font-black border-t border-zinc-200 pt-2">
                    <span>Total a pagar:</span>
                    <span class="text-base text-zinc-950" x-text="'$' + itemFinalPrice.toFixed(2)"></span>
                </div>
                <div class="flex justify-between items-center text-zinc-600 pt-1">
                    <span>Tu saldo disponible:</span>
                    <span class="font-bold text-zinc-900" x-text="'$' + userBalance.toFixed(2)"></span>
                </div>
                <div class="flex justify-between items-center font-bold">
                    <span>Saldo restante tras la compra:</span>
                    <span :class="(userBalance - itemFinalPrice) >= 0 ? 'text-emerald-600' : 'text-red-500'" x-text="'$' + (userBalance - itemFinalPrice).toFixed(2)"></span>
                </div>
            </div>

            <!-- Botones de Acción -->
            <template x-if="userBalance >= itemFinalPrice">
                <form :action="buyItemUrl" method="POST" class="space-y-2">
                    @csrf
                    <button type="submit" class="w-full py-3.5 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-sm transition-all cursor-pointer">
                        Confirmar y Comprar Ítem
                    </button>
                    <button type="button" @click="showBuyItemModal = false" class="w-full py-2 text-xs font-bold text-zinc-500 hover:text-zinc-900 text-center cursor-pointer">
                        Cancelar
                    </button>
                </form>
            </template>

            <template x-if="userBalance < itemFinalPrice">
                <div class="space-y-3">
                    <div class="p-3 bg-red-50 border border-red-200 text-red-700 text-xs rounded-xl font-medium text-center">
                        No dispones de saldo suficiente en tu billetera para adquirir este ítem.
                    </div>
                    <a href="{{ route('wallet.index') }}" class="block text-center w-full py-3.5 rounded-full bg-zinc-900 hover:bg-black text-white font-bold text-sm ">
                        Recargar Saldo →
                    </a>
                </div>
            </template>
        </div>
    </div>

    {{-- MODAL DE RECLAMACIÓN DE DERECHOS DE AUTOR (Deshabilitado temporalmente)
    <div 
        x-show="showClaimModal" 
        x-cloak 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
        style="display: none;"
    >
        <div 
            @click.away="showClaimModal = false"
            x-show="showClaimModal"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            class="bg-white rounded-[32px] p-6 md:p-8 max-w-lg w-full border border-zinc-200/80 text-zinc-900 space-y-5 max-h-[90vh] overflow-y-auto"
        >
            <div class="flex items-center justify-between border-b border-zinc-100 pb-3">
                <div class="flex items-center gap-2">
                    <i data-lucide="scale" class="w-5 h-5 text-zinc-900 flex-shrink-0"></i>
                    <div>
                        <h3 class="text-base font-black text-zinc-950">Notificación de Infracción de Derechos (DMCA)</h3>
                        <p class="text-[11px] text-zinc-500">Reporta uso no autorizado de tu obra, audio, beats o diseño.</p>
                    </div>
                </div>
                <button type="button" @click="showClaimModal = false" class="text-zinc-400 hover:text-zinc-900 p-1 inline-flex items-center cursor-pointer" aria-label="Cerrar"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>

            <form action="{{ route('copyright.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="hidden" name="product_item_id" :value="claimItemId">

                <!-- Elemento reclamado -->
                <div class="p-3 bg-zinc-50 border border-zinc-200 rounded-xl">
                    <span class="text-[10px] font-bold text-zinc-500 uppercase tracking-wider block">Recurso a Reclamar:</span>
                    <span class="font-extrabold text-zinc-950 text-xs">
                        {{ $product->title }}
                        <span x-show="claimItemTitle" class="text-red-600 font-bold" x-text="' → Ítem: ' + claimItemTitle"></span>
                    </span>
                </div>

                <!-- Datos del Reclamante -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-zinc-700 mb-1">Nombre Completo o Empresa *</label>
                        <input type="text" name="claimant_name" value="{{ auth()->check() ? auth()->user()->name : '' }}" required placeholder="Nombre del titular o representante" class="w-full bg-zinc-50 border border-zinc-200 rounded-xl px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-[#8be836]">
                    </div>

                    <div>
                        <label class="block font-bold text-zinc-700 mb-1">Correo Electrónico de Contacto *</label>
                        <input type="email" name="claimant_email" value="{{ auth()->check() ? auth()->user()->email : '' }}" required placeholder="legal@tudominio.com" class="w-full bg-zinc-50 border border-zinc-200 rounded-xl px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-[#8be836]">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-zinc-700 mb-1">Relación con el Contenido *</label>
                        <select name="claimant_type" required class="w-full bg-zinc-50 border border-zinc-200 rounded-xl px-3 py-2 text-xs font-semibold focus:outline-none">
                            <option value="owner">Autor / Creador Original</option>
                            <option value="exclusive_licensee">Titular de Licencia Exclusiva</option>
                            <option value="legal_representative">Representante Legal / Sello Discográfico</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-bold text-zinc-700 mb-1">Sello o Compañía (Opcional)</label>
                        <input type="text" name="claimant_company" placeholder="Ej. Sony, Warner, Estudio Propio" class="w-full bg-zinc-50 border border-zinc-200 rounded-xl px-3 py-2 text-xs focus:outline-none">
                    </div>
                </div>

                <!-- Obra Original y Enlace de Prueba -->
                <div class="space-y-3 p-3.5 rounded-xl bg-zinc-50 border border-zinc-200">
                    <div>
                        <label class="block font-bold text-zinc-800 mb-1">Título de la Obra Original Protegida *</label>
                        <input type="text" name="original_work_title" required placeholder="Ej. Beat 'Summer Vibes' / Song Master 2024" class="w-full bg-white border border-zinc-200 rounded-xl px-3 py-2 text-xs focus:outline-none">
                    </div>

                    <div>
                        <label class="block font-bold text-zinc-800 mb-1">Enlace de Prueba Oficial (Spotify, YouTube, Beatstars, etc.) *</label>
                        <input type="url" name="original_work_url" required placeholder="https://open.spotify.com/... o https://youtube.com/watch?v=..." class="w-full bg-white border border-zinc-200 rounded-xl px-3 py-2 text-xs focus:outline-none">
                        <span class="text-[10px] text-zinc-400 block mt-0.5">Enlace público donde podamos verificar tu titularidad de la obra.</span>
                    </div>

                    <div>
                        <label class="block font-bold text-zinc-800 mb-1">Tipo de Infracción *</label>
                        <select name="infringement_type" required class="w-full bg-white border border-zinc-200 rounded-xl px-3 py-2 text-xs font-semibold focus:outline-none">
                            <option value="unauthorized_sample">Uso no autorizado de sample / stems / loops</option>
                            <option value="audio_theft">Robo completo de master o beat</option>
                            <option value="artwork_theft">Copia o plagio de arte de portada / ilustración</option>
                            <option value="full_copy">Copia íntegra de pack comercial</option>
                            <option value="trademark">Uso indebido de marca registrada o nombre artístico</option>
                            <option value="other">Otro tipo de infracción de propiedad intelectual</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-bold text-zinc-800 mb-1">Detalle de la Infracción *</label>
                        <textarea name="description" rows="3" required placeholder="Explica detalladamente la infracción: marcas de tiempo exactas (ej. min 0:15 a 0:45), similitud de acordes, elementos robados..." class="w-full bg-white border border-zinc-200 rounded-xl p-3 text-xs focus:outline-none"></textarea>
                    </div>
                </div>

                <!-- Declaración Jurada y Firma Electrónica -->
                <div class="space-y-3 pt-1">
                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <input type="checkbox" name="good_faith_confirmed" value="1" required class="checkbox checkbox-sm checkbox-success rounded mt-0.5">
                        <span class="text-[11px] text-zinc-600 leading-snug">
                            Declaro bajo pena de perjurio que creo de buena fe que el uso del material no está autorizado por el titular de los derechos, su agente o la ley, y que la información proporcionada es verídica y precisa.
                        </span>
                    </label>

                    <div>
                        <label class="block font-bold text-zinc-800 mb-1">Firma Digital (Escribe tu Nombre Completo Legal) *</label>
                        <input type="text" name="signature" required placeholder="Tu Nombre Completo como firma legal vinculante" class="w-full bg-zinc-50 border border-zinc-200 rounded-xl px-3 py-2 text-xs font-semibold focus:outline-none focus:ring-1 focus:ring-[#8be836]">
                    </div>
                </div>

                <!-- Botones -->
                <div class="flex items-center justify-end gap-2 pt-3 border-t border-zinc-100">
                    <button type="button" @click="showClaimModal = false" class="px-4 py-2 text-xs font-bold text-zinc-500 hover:text-zinc-900 cursor-pointer">
                        Cancelar
                    </button>
                    <button type="submit" class="px-6 py-2.5 rounded-full bg-red-600 hover:bg-red-700 text-white font-black text-xs transition-colors cursor-pointer">
                        Enviar Reclamación Formal
                    </button>
                </div>
            </form>
        </div>
    </div>
    --}}

</div>
@endsection
