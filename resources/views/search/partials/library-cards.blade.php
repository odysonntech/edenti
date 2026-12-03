@forelse($libraries as $product)
    <div class="library-card bg-white rounded-3xl p-4 border border-zinc-200/80 hover:border-zinc-300 transition-all flex flex-col justify-between group">
        <div>
            <!-- Portada de la Librería con Preview Multimedia (Video / Audio / Imagen) -->
            @php
                $cardPreviewType = $product->quick_preview_type;
                $cardPreviewUrl = $product->quick_preview_url;
            @endphp
            <div
                class="aspect-video w-full rounded-2xl overflow-hidden bg-zinc-900 border border-zinc-100 relative mb-3 group/card"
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
                    <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-zinc-900/40 to-transparent flex items-end p-3 z-0">
                        <span class="text-xs font-bold text-white truncate">{{ $product->title }}</span>
                    </div>
                    <!-- Badge de Categoría / Tipo -->
                    <span class="absolute top-2.5 left-2.5 z-20 px-2.5 py-1 rounded-full bg-black/60 backdrop-blur-md text-[10px] font-bold text-white border border-white/10 uppercase tracking-wider">
                        {{ $product->type_label ?: ($product->category->name ?? 'Recurso') }}
                    </span>
                    <!-- Badge de Ítems -->
                    @if($product->items_count > 0)
                        <span class="absolute top-2.5 right-2.5 z-20 px-2 py-0.5 rounded-full bg-[#8be836] text-[10px] font-black text-zinc-950">
                            {{ $product->items_count }} {{ $product->items_count === 1 ? 'ítem' : 'ítems' }}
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

            <!-- Título y Categoría -->
            <div class="px-1">
                <a href="{{ route('marketplace.show', $product) }}" class="block">
                    <h4 class="text-sm font-bold text-zinc-900 group-hover:text-black line-clamp-1 transition-colors">
                        {{ $product->title }}
                    </h4>
                </a>

                <!-- Creador -->
                @if($product->user)
                    <div class="flex items-center gap-1.5 mt-1">
                        <a href="{{ $product->user->profile_url }}" class="flex items-center gap-1.5 text-xs text-zinc-500 hover:text-black hover:underline truncate">
                            <img src="{{ $product->user->avatar_url }}" alt="{{ $product->user->name }}" class="w-4 h-4 rounded-full object-cover border border-zinc-200">
                            <span class="font-semibold truncate">{{ $product->user->name }}</span>
                            @if($product->user->isVerified())
                                <x-verified-badge size="w-3.5 h-3.5" />
                            @endif
                        </a>
                    </div>
                @endif

                <p class="text-[11px] text-zinc-400 mt-1 flex items-center gap-1.5 line-clamp-1">
                    <span>{{ $product->category->name ?? 'Catálogo' }}</span>
                    @if($product->subcategory)
                        <span>•</span>
                        <span>{{ $product->subcategory->name }}</span>
                    @endif
                </p>
            </div>
        </div>

        <!-- Pie de Tarjeta: Precio y Botón de Acción -->
        @php
            $cardDiscount = $product->getActiveDiscount(auth()->user());
            $cardFinalPrice = $cardDiscount ? (float) $cardDiscount['final_price'] : (float) $product->price;
        @endphp
        <div class="mt-4 pt-3 border-t border-zinc-100 flex items-center justify-between px-1">
            <div class="flex flex-col">
                <span class="text-[10px] uppercase font-bold text-zinc-400">{{ __('Pack Completo') }}</span>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-base font-black text-zinc-950">${{ number_format($cardFinalPrice, 2) }}</span>
                    @if($cardDiscount)
                        <span class="text-[11px] font-semibold text-zinc-400 line-through">${{ number_format($product->price, 2) }}</span>
                        <span class="px-1.5 py-0.5 rounded-full bg-[#8be836] text-zinc-950 text-[9px] font-black">{{ $cardDiscount['badge'] }}</span>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-1.5">
                <x-like-button
                    :url="route('products.like', $product)"
                    :liked="$product->isLikedBy(auth()->user())"
                    :count="$product->likes_count"
                    size="sm"
                />
                <x-save-button
                    :product-id="$product->id"
                    :url="route('products.save', $product)"
                    :saved="$product->isSavedBy(auth()->user())"
                    :count="$product->saves_count"
                    size="sm"
                />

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
    </div>
@empty
    <div class="col-span-full py-12 text-center bg-white rounded-3xl border border-zinc-200/80 p-6">
        <i data-lucide="folder-search" class="w-10 h-10 text-zinc-300 mx-auto mb-2"></i>
        <h4 class="text-sm font-bold text-zinc-700">No se encontraron librerías</h4>
        <p class="text-xs text-zinc-400 mt-1">Prueba con otras palabras clave o restablece los filtros.</p>
    </div>
@endforelse
