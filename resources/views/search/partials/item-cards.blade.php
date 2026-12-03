@forelse($items as $item)
    <div class="item-card bg-white rounded-2xl p-3.5 border border-zinc-200/80 hover:border-zinc-300 transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-3 group">
        
        <div class="flex items-center gap-3.5 min-w-0">
            <!-- Control de Preview (Audio / Video / Imagen) -->
            @php
                $previewUrl = $item->preview_url;
                $previewType = $item->preview_type;
                $itemCategorySlug = strtolower((string) ($item->product?->category?->slug ?? ''));
                $fallbackIcon = match (true) {
                    str_contains($itemCategorySlug, 'video') => 'video',
                    str_contains($itemCategorySlug, 'image') => 'image',
                    str_contains($itemCategorySlug, 'sound') || str_contains($itemCategorySlug, 'music') => 'file-audio',
                    default => 'file',
                };
            @endphp

            @if($previewUrl && $previewType === 'image')
                <button
                    type="button"
                    onclick='window.openMediaPreview({!! \App\Support\MediaPreview::jsonPayload($previewUrl, "image", $item->title, $item->product->title ?? "edenti", $item->product->cover_url ?? "", route("marketplace.show", $item->product)) !!})'
                    class="w-11 h-11 rounded-xl overflow-hidden bg-zinc-900 border border-zinc-200 relative group/img flex-shrink-0 cursor-pointer"
                    title="Ver imagen preview"
                >
                    <img src="{{ $previewUrl }}" alt="{{ $item->title }}" class="w-full h-full object-cover">
                    <span class="absolute inset-0 bg-black/45 opacity-0 group-hover/img:opacity-100 transition-opacity flex items-center justify-center text-white">
                        <i data-lucide="maximize-2" class="w-3.5 h-3.5 text-[#8be836]"></i>
                    </span>
                </button>
            @elseif($previewUrl && $previewType === 'video')
                <button
                    type="button"
                    onclick='window.openMediaPreview({!! \App\Support\MediaPreview::jsonPayload($previewUrl, "video", $item->title, $item->product->title ?? "edenti", $item->product->cover_url ?? "", route("marketplace.show", $item->product)) !!})'
                    onmouseenter="window.playEdentiHoverVideo(this.querySelector('video'))"
                    onmouseleave="window.stopEdentiHoverVideo(this.querySelector('video'))"
                    class="w-16 h-11 rounded-xl overflow-hidden bg-zinc-950 border border-zinc-800 relative flex-shrink-0 cursor-pointer"
                    title="Ver video preview"
                >
                    <video src="{{ $previewUrl }}" muted loop playsinline preload="metadata" class="w-full h-full object-cover"></video>
                    <span class="absolute inset-0 bg-black/40 flex items-center justify-center">
                        <span class="w-6 h-6 rounded-full bg-[#8be836] text-zinc-950 flex items-center justify-center">
                            <i data-lucide="play" class="w-3 h-3 fill-current"></i>
                        </span>
                    </span>
                </button>
            @elseif($previewUrl)
                <button 
                    type="button" 
                    onclick='window.openMediaPreview({!! \App\Support\MediaPreview::jsonPayload($previewUrl, $previewType ?: "audio", $item->title, $item->product->user->name ?? "Creador", $item->product->cover_url ?? "", route("marketplace.show", $item->product)) !!})'
                    class="w-10 h-10 rounded-xl bg-zinc-950 text-[#8be836] hover:bg-black flex items-center justify-center flex-shrink-0 transition-transform active:scale-95 cursor-pointer"
                    title="Reproducir audio demo"
                >
                    <i data-lucide="play" class="w-4 h-4 fill-[#8be836]"></i>
                </button>
            @else
                <div class="w-10 h-10 rounded-xl bg-zinc-100 text-zinc-500 flex items-center justify-center flex-shrink-0">
                    <i data-lucide="{{ $fallbackIcon }}" class="w-5 h-5"></i>
                </div>
            @endif

            <!-- Título e Información -->
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2 flex-wrap">
                    <a href="{{ route('marketplace.show', $item->product) }}" class="text-sm font-bold text-zinc-900 group-hover:text-black hover:underline truncate">
                        {{ $item->title }}
                    </a>
                    @if($item->type_label)
                        <span class="px-2 py-0.5 rounded-full bg-zinc-100 text-[10px] font-black text-zinc-600 uppercase tracking-wider">
                            {{ $item->type_label }}
                        </span>
                    @endif
                </div>

                <div class="flex items-center gap-2 text-xs text-zinc-400 mt-0.5 truncate">
                    <span>Librería:</span>
                    <a href="{{ route('marketplace.show', $item->product) }}" class="text-zinc-600 font-semibold hover:underline truncate">
                        {{ $item->product->title }}
                    </a>
                    @if($item->product->user)
                        <span>•</span>
                        <a href="{{ $item->product->user->profile_url }}" class="hover:underline flex items-center gap-1 text-zinc-500">
                            <span>{{ $item->product->user->name }}</span>
                            @if($item->product->user->isVerified())
                                <x-verified-badge size="w-3 h-3" />
                            @endif
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <!-- Precio y Acciones a la Derecha -->
        <div class="flex items-center justify-between sm:justify-end gap-3.5 border-t sm:border-t-0 pt-2 sm:pt-0 border-zinc-100 flex-shrink-0">
            @if($item->duration_seconds)
                <span class="text-xs font-mono text-zinc-400 hidden md:inline">
                    {{ gmdate("i:s", $item->duration_seconds) }}
                </span>
            @endif

            @php
                $itemCardDiscount = $item->getActiveDiscount(auth()->user());
                $itemCardFinalPrice = $itemCardDiscount ? (float) $itemCardDiscount['final_price'] : (float) $item->price;
            @endphp
            <div class="flex items-center gap-1.5">
                @if($itemCardDiscount)
                    <span class="px-1.5 py-0.5 rounded-full bg-[#8be836] text-zinc-950 text-[9px] font-black">{{ $itemCardDiscount['badge'] }}</span>
                    <span class="text-xs font-semibold text-zinc-400 line-through">${{ number_format($item->price, 2) }}</span>
                @endif
                <span class="text-sm font-black text-zinc-950">
                    ${{ number_format($itemCardFinalPrice, 2) }}
                </span>
            </div>

            <div class="flex items-center gap-1.5">
                <x-like-button
                    :url="route('items.like', $item)"
                    :liked="$item->isLikedBy(auth()->user())"
                    :count="$item->likes_count"
                    size="sm"
                />
                <x-save-button
                    :item-id="$item->id"
                    :url="route('items.save', $item)"
                    :saved="$item->isSavedBy(auth()->user())"
                    :count="$item->saves_count"
                    size="sm"
                />
            </div>

            <a 
                href="{{ route('marketplace.show', $item->product) }}" 
                class="px-3.5 py-1.5 rounded-full bg-zinc-900 hover:bg-black text-white text-xs font-bold transition-all flex items-center gap-1.5"
            >
                <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                <span>Ver Ítem</span>
            </a>
        </div>

    </div>
@empty
    <div class="py-12 text-center bg-white rounded-3xl border border-zinc-200/80 p-6">
        <i data-lucide="music" class="w-10 h-10 text-zinc-300 mx-auto mb-2"></i>
        <h4 class="text-sm font-bold text-zinc-700">No se encontraron ítems individuales</h4>
        <p class="text-xs text-zinc-400 mt-1">Intenta con otra búsqueda o filtro.</p>
    </div>
@endforelse
