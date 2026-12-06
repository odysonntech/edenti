@php $currentUser = auth()->user(); @endphp

@forelse($entries as $entry)
    @php
        $kind = $entry['kind'];
        $model = $entry['model'];
        $reason = $entry['reason'] ?? '';
    @endphp

    @if($kind === 'library')
        @php
            /** @var \App\Models\Product $product */
            $product = $model;
            $cardPreviewType = $product->quick_preview_type;
            $cardPreviewUrl = $product->quick_preview_url;
            $cardDiscount = $product->getActiveDiscount($currentUser);
            $cardFinalPrice = $cardDiscount ? (float) $cardDiscount['final_price'] : (float) $product->price;
        @endphp
        <article
            x-data="{
                dismissed: false,
                dismiss() {
                    this.dismissed = true;
                    window.trackEdentiInteraction?.('dislike', 'product', {{ (int) $product->id }});
                },
                undo() {
                    this.dismissed = false;
                    window.trackEdentiInteraction?.('undo_dislike', 'product', {{ (int) $product->id }});
                }
            }"
            class="bg-white rounded-3xl border border-zinc-200/80 hover:border-zinc-300 overflow-hidden flex flex-col justify-between transition-all group"
        >
            <div x-show="dismissed" x-cloak class="p-6 flex-1 flex flex-col items-center justify-center text-center gap-3 min-h-[260px]" style="display: none;">
                <div class="w-11 h-11 rounded-full bg-zinc-100 text-zinc-400 flex items-center justify-center">
                    <i data-lucide="eye-off" class="w-5 h-5"></i>
                </div>
                <div class="space-y-1">
                    <p class="text-xs font-black text-zinc-800">{{ __('Marcado como «No me interesa»') }}</p>
                    <p class="text-[11px] text-zinc-500">{{ __('Ajustaremos tus recomendaciones para mostrar menos contenido similar.') }}</p>
                </div>
                <button type="button" @click="undo()" class="px-4 py-1.5 rounded-full bg-zinc-100 hover:bg-zinc-200 text-zinc-800 text-xs font-bold cursor-pointer">
                    {{ __('Deshacer') }}
                </button>
            </div>

            <div x-show="!dismissed" class="flex flex-col justify-between flex-1">
            <div>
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
                            loading="lazy"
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
                            <div class="w-10 h-10 rounded-2xl bg-white/10 border border-white/10 text-[#8be836] flex items-center justify-center mb-1.5">
                                <i data-lucide="layers" class="w-5 h-5"></i>
                            </div>
                            <span class="text-xs font-bold text-white/90 line-clamp-1 capitalize">{{ $product->title }}</span>
                        </div>
                        <span class="absolute top-3 left-3 z-20 px-2.5 py-1 rounded-full bg-black/70 backdrop-blur-md text-white text-[10px] font-bold border border-white/10 uppercase tracking-wider">
                            {{ $product->type_label ?: ($product->category?->name ?? __('Librería')) }}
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
                            onclick='window.trackEdentiInteraction?.("preview", "product", {{ (int) $product->id }}); window.openMediaPreview({!! \App\Support\MediaPreview::jsonPayload($cardPreviewUrl, $cardPreviewType, $product->title, $product->user->name ?? "edenti", $product->cover_url, route("marketplace.show", $product)) !!})'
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

                <div class="p-4 pb-3 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        @if($reason)
                            <div class="inline-flex items-center gap-1 text-[10px] font-bold text-[#6fae2b] min-w-0">
                                <i data-lucide="sparkles" class="w-3 h-3 flex-shrink-0"></i>
                                <span class="truncate">{{ $reason }}</span>
                            </div>
                        @else
                            <span></span>
                        @endif
                        <button
                            type="button"
                            @click="dismiss()"
                            class="tooltip tooltip-left w-6 h-6 rounded-full text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100 inline-flex items-center justify-center flex-shrink-0 transition-colors cursor-pointer"
                            data-tip="{{ __('No me interesa') }}"
                            aria-label="{{ __('No me interesa') }}"
                        >
                            <i data-lucide="thumbs-down" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>

                    <a href="{{ route('marketplace.show', $product) }}" class="block font-black text-sm text-zinc-950 hover:underline line-clamp-1 capitalize">
                        {{ $product->title }}
                    </a>

                    @if($product->user)
                        <a href="{{ $product->user->profile_url }}" class="flex items-center gap-1.5 min-w-0 text-xs text-zinc-500 hover:text-zinc-900 font-semibold transition-colors">
                            <img src="{{ $product->user->avatar_url }}" alt="{{ $product->user->name }}" class="w-5 h-5 rounded-full object-cover border border-zinc-200 flex-shrink-0" loading="lazy">
                            <span class="truncate">{{ $product->user->name }}</span>
                            @if($product->user->isVerified())
                                <x-verified-badge size="w-3.5 h-3.5" />
                            @endif
                        </a>
                    @endif
                </div>
            </div>

            <div class="px-4 py-3 border-t border-zinc-100 flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <span class="text-[9px] font-bold uppercase tracking-wider text-zinc-400 block">{{ __('Precio Pack') }}</span>
                    <div class="flex items-baseline gap-1.5 flex-wrap">
                        <span class="text-sm font-black text-zinc-950">${{ number_format($cardFinalPrice, 2) }}</span>
                        @if($cardDiscount)
                            <span class="text-[11px] font-semibold text-zinc-400 line-through">${{ number_format($product->price, 2) }}</span>
                            <span class="px-1.5 py-0.5 rounded-full bg-[#8be836] text-zinc-950 text-[9px] font-black">{{ $cardDiscount['badge'] }}</span>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-1.5 flex-shrink-0">
                    <x-like-button :url="route('products.like', $product)" :liked="$product->isLikedBy($currentUser)" :count="$product->likes_count" size="sm" />
                    <x-save-button :product-id="$product->id" :url="route('products.save', $product)" :saved="$product->isSavedBy($currentUser)" :count="$product->saves_count" size="sm" />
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
        </article>

    @elseif($kind === 'item')
        @php
            /** @var \App\Models\ProductItem $item */
            $item = $model;
            $parent = $item->product;
            $itemPreviewUrl = $item->preview_url ?: $parent?->quick_preview_url;
            $itemPreviewType = $item->preview_type ?: $parent?->quick_preview_type;
            $itemDiscount = $item->getActiveDiscount($currentUser);
            $itemFinalPrice = $itemDiscount ? (float) $itemDiscount['final_price'] : (float) $item->price;
        @endphp
        @if($parent)
        <article
            x-data="{
                dismissed: false,
                dismiss() {
                    this.dismissed = true;
                    window.trackEdentiInteraction?.('dislike', 'item', {{ (int) $item->id }});
                },
                undo() {
                    this.dismissed = false;
                    window.trackEdentiInteraction?.('undo_dislike', 'item', {{ (int) $item->id }});
                }
            }"
            class="bg-white rounded-3xl border border-zinc-200/80 hover:border-zinc-300 overflow-hidden flex flex-col justify-between transition-all group"
        >
            <div x-show="dismissed" x-cloak class="p-6 flex-1 flex flex-col items-center justify-center text-center gap-3 min-h-[220px]" style="display: none;">
                <div class="w-11 h-11 rounded-full bg-zinc-100 text-zinc-400 flex items-center justify-center">
                    <i data-lucide="eye-off" class="w-5 h-5"></i>
                </div>
                <div class="space-y-1">
                    <p class="text-xs font-black text-zinc-800">{{ __('Marcado como «No me interesa»') }}</p>
                    <p class="text-[11px] text-zinc-500">{{ __('Mostraremos menos ítems de este estilo.') }}</p>
                </div>
                <button type="button" @click="undo()" class="px-4 py-1.5 rounded-full bg-zinc-100 hover:bg-zinc-200 text-zinc-800 text-xs font-bold cursor-pointer">
                    {{ __('Deshacer') }}
                </button>
            </div>

            <div x-show="!dismissed" class="flex flex-col justify-between flex-1">
            <div class="p-4 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/25 text-[10px] font-black uppercase tracking-wider inline-flex items-center gap-1 whitespace-nowrap flex-shrink-0">
                        <i data-lucide="file-audio" class="w-3 h-3"></i>
                        {{ __('Ítem') }}
                    </span>
                    <div class="flex items-center gap-1.5 min-w-0">
                        @if($reason)
                            <span class="inline-flex items-center gap-1 text-[10px] font-bold text-[#6fae2b] truncate">
                                <i data-lucide="sparkles" class="w-3 h-3 flex-shrink-0"></i>
                                <span class="truncate">{{ $reason }}</span>
                            </span>
                        @endif
                        <button
                            type="button"
                            @click="dismiss()"
                            class="tooltip tooltip-left w-6 h-6 rounded-full text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100 inline-flex items-center justify-center flex-shrink-0 transition-colors cursor-pointer"
                            data-tip="{{ __('No me interesa') }}"
                            aria-label="{{ __('No me interesa') }}"
                        >
                            <i data-lucide="thumbs-down" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>
                </div>

                <div class="flex items-center gap-3.5">
                    <div class="w-16 h-16 rounded-2xl overflow-hidden bg-zinc-900 flex-shrink-0 border border-zinc-200/70 relative group/thumb">
                        <img src="{{ $parent->cover_url }}" alt="{{ $item->title }}" class="w-full h-full object-cover" loading="lazy" onerror="this.style.opacity='0';">
                        @if($itemPreviewUrl && $itemPreviewType)
                            <button
                                type="button"
                                onclick='window.trackEdentiInteraction?.("preview", "item", {{ (int) $item->id }}); window.openMediaPreview({!! \App\Support\MediaPreview::jsonPayload($itemPreviewUrl, $itemPreviewType, $item->title, $parent->user->name ?? $parent->title, $parent->cover_url, route("marketplace.show", $parent)) !!})'
                                class="absolute inset-0 bg-black/55 hover:bg-black/75 text-white flex items-center justify-center transition-colors cursor-pointer"
                                title="{{ \App\Support\MediaPreview::label($itemPreviewType) }}"
                            >
                                @if($itemPreviewType === 'image')
                                    <i data-lucide="maximize-2" class="w-4 h-4 text-[#8be836]"></i>
                                @else
                                    <i data-lucide="play" class="w-5 h-5 fill-current text-[#8be836]"></i>
                                @endif
                            </button>
                        @endif
                    </div>

                    <div class="min-w-0 flex-1 space-y-1">
                        <a href="{{ route('marketplace.show', $parent) }}" class="block font-black text-sm text-zinc-950 hover:underline truncate">
                            {{ $item->title }}
                        </a>
                        <p class="text-[11px] text-zinc-500 truncate">
                            {{ __('De:') }} <a href="{{ route('marketplace.show', $parent) }}" class="font-bold hover:underline">{{ $parent->title }}</a>
                        </p>
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="px-2 py-0.5 rounded-full bg-zinc-100 text-zinc-600 text-[10px] font-bold">{{ $item->type_label }}</span>
                            @if($item->file_size_bytes)
                                <span class="text-[10px] font-mono text-zinc-400">{{ $item->formatted_size }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                @if($item->description)
                    <p class="text-xs text-zinc-500 line-clamp-2 leading-relaxed">{{ $item->description }}</p>
                @endif

                @if($parent->user)
                    <a href="{{ $parent->user->profile_url }}" class="flex items-center gap-1.5 text-xs text-zinc-500 hover:text-zinc-900 font-semibold pt-1">
                        <img src="{{ $parent->user->avatar_url }}" alt="{{ $parent->user->name }}" class="w-5 h-5 rounded-full object-cover border border-zinc-200 flex-shrink-0" loading="lazy">
                        <span class="truncate">{{ $parent->user->name }}</span>
                        @if($parent->user->isVerified())
                            <x-verified-badge size="w-3.5 h-3.5" />
                        @endif
                    </a>
                @endif
            </div>

            <div class="px-4 py-3 border-t border-zinc-100 flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <span class="text-[9px] font-bold uppercase tracking-wider text-zinc-400 block">{{ __('Precio Ítem') }}</span>
                    <div class="flex items-baseline gap-1.5">
                        <span class="text-sm font-black text-zinc-950">${{ number_format($itemFinalPrice, 2) }}</span>
                        @if($itemDiscount)
                            <span class="text-[11px] text-zinc-400 line-through">${{ number_format($item->price, 2) }}</span>
                            <span class="px-1.5 py-0.5 rounded-full bg-[#8be836] text-zinc-950 text-[9px] font-black">{{ $itemDiscount['badge'] }}</span>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-1.5 flex-shrink-0">
                    <x-like-button :url="route('items.like', $item)" :liked="$item->isLikedBy($currentUser)" :count="$item->likes_count" size="sm" />
                    <a
                        href="{{ route('marketplace.show', $parent) }}"
                        class="tooltip tooltip-top w-8 h-8 rounded-full bg-zinc-900 hover:bg-black text-white inline-flex items-center justify-center flex-shrink-0 transition-all hover:scale-105"
                        data-tip="{{ __('Ver Pack') }}"
                        aria-label="{{ __('Ver Pack') }}"
                    >
                        <i data-lucide="eye" class="w-4 h-4"></i>
                    </a>
                </div>
            </div>
            </div>
        </article>
        @endif

    @elseif($kind === 'creator')
        @php
            /** @var \App\Models\User $creator */
            $creator = $model;
            // $isFollowingCreator = $currentUser ? $currentUser->isFollowing($creator) : false;
        @endphp
        <article
            x-data="{
                dismissed: false,
                dismiss() {
                    this.dismissed = true;
                    window.trackEdentiInteraction?.('dislike', 'user', {{ (int) $creator->id }});
                },
                undo() {
                    this.dismissed = false;
                    window.trackEdentiInteraction?.('undo_dislike', 'user', {{ (int) $creator->id }});
                }
            }"
            class="bg-white rounded-3xl border border-zinc-200/80 hover:border-zinc-300 overflow-hidden flex flex-col justify-between transition-all group"
        >
            <div x-show="dismissed" x-cloak class="p-6 flex-1 flex flex-col items-center justify-center text-center gap-3 min-h-[260px]" style="display: none;">
                <div class="w-11 h-11 rounded-full bg-zinc-100 text-zinc-400 flex items-center justify-center">
                    <i data-lucide="eye-off" class="w-5 h-5"></i>
                </div>
                <div class="space-y-1">
                    <p class="text-xs font-black text-zinc-800">{{ __('Creador ocultado de tu feed') }}</p>
                    <p class="text-[11px] text-zinc-500">{{ __('No volveremos a recomendarte este creador aquí.') }}</p>
                </div>
                <button type="button" @click="undo()" class="px-4 py-1.5 rounded-full bg-zinc-100 hover:bg-zinc-200 text-zinc-800 text-xs font-bold cursor-pointer">
                    {{ __('Deshacer') }}
                </button>
            </div>

            <div x-show="!dismissed" class="flex flex-col justify-between flex-1">
            <div>
                <!-- Mini portada del creador -->
                <div class="h-20 bg-gradient-to-r from-zinc-900 via-zinc-800 to-emerald-950 relative overflow-hidden">
                    @if($creator->cover_url)
                        <img src="{{ $creator->cover_url }}" alt="{{ $creator->name }}" class="w-full h-full object-cover opacity-80" loading="lazy">
                    @endif
                    <span class="absolute top-2.5 left-3 px-2.5 py-0.5 rounded-full bg-black/70 text-[#8be836] text-[10px] font-black uppercase tracking-wider border border-white/10 inline-flex items-center gap-1">
                        <i data-lucide="user-check" class="w-3 h-3"></i>
                        {{ __('Creador') }}
                    </span>
                    <button
                        type="button"
                        @click="dismiss()"
                        class="tooltip tooltip-left absolute top-2.5 right-3 w-7 h-7 rounded-full bg-black/65 hover:bg-black text-white/80 hover:text-white inline-flex items-center justify-center transition-colors cursor-pointer"
                        data-tip="{{ __('No me interesa') }}"
                        aria-label="{{ __('No me interesa') }}"
                    >
                        <i data-lucide="thumbs-down" class="w-3.5 h-3.5"></i>
                    </button>
                </div>

                <div class="px-4 pb-4 -mt-7 relative z-10 space-y-3">
                    <div class="flex items-end justify-between gap-2">
                        <a href="{{ $creator->profile_url }}" class="w-14 h-14 rounded-full overflow-hidden border-2 border-white bg-zinc-900 flex-shrink-0 block">
                            <img src="{{ $creator->avatar_url }}" alt="{{ $creator->name }}" class="w-full h-full object-cover" loading="lazy">
                        </a>

                        {{-- Botón Seguir / Siguiendo (Deshabilitado temporalmente)
                        @auth
                            @if($currentUser->id !== $creator->id)
                                <button
                                    type="button"
                                    x-data="{
                                        following: {{ $isFollowingCreator ? 'true' : 'false' }},
                                        busy: false,
                                        async toggle() {
                                            if (this.busy) return;
                                            this.busy = true;
                                            try {
                                                const res = await fetch('{{ route('user.follow', $creator) }}', {
                                                    method: 'POST',
                                                    headers: {
                                                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '{{ csrf_token() }}',
                                                        'Accept': 'application/json'
                                                    }
                                                });
                                                const data = await res.json();
                                                if (data.success) this.following = !!data.following;
                                            } finally {
                                                this.busy = false;
                                            }
                                        }
                                    }"
                                    @click="toggle()"
                                    :class="following ? 'bg-zinc-100 text-zinc-800 border border-zinc-200' : 'bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950'"
                                    class="px-3.5 py-1.5 rounded-full text-xs font-black transition-all cursor-pointer"
                                    x-text="following ? '{{ __('Siguiendo') }}' : '{{ __('Seguir') }}'"
                                ></button>
                            @endif
                        @else
                            <a href="{{ route('login') }}" class="px-3.5 py-1.5 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 text-xs font-black">
                                {{ __('Seguir') }}
                            </a>
                        @endauth
                        --}}
                    </div>

                    <div>
                        @if($reason)
                            <div class="inline-flex items-center gap-1 text-[10px] font-bold text-[#6fae2b] mb-0.5">
                                <i data-lucide="sparkles" class="w-3 h-3"></i>
                                <span>{{ $reason }}</span>
                            </div>
                        @endif
                        <a href="{{ $creator->profile_url }}" class="flex items-center gap-1.5 font-black text-sm text-zinc-950 hover:underline">
                            <span class="truncate">{{ $creator->name }}</span>
                            @if($creator->isVerified())
                                <x-verified-badge size="w-3.5 h-3.5" />
                            @endif
                        </a>
                        @if($creator->username)
                            <p class="text-[11px] text-zinc-400 truncate">{{ '@'.$creator->username }}</p>
                        @endif
                        @if($creator->headline || $creator->bio)
                            <p class="text-xs text-zinc-500 line-clamp-2 mt-1">{{ $creator->headline ?: $creator->bio }}</p>
                        @endif
                    </div>

                    @if($creator->products->isNotEmpty())
                        <div class="grid grid-cols-3 gap-1.5 pt-1">
                            @foreach($creator->products->take(3) as $miniProduct)
                                <a href="{{ route('marketplace.show', $miniProduct) }}" class="aspect-square rounded-xl overflow-hidden bg-zinc-900 border border-zinc-200/60 block" title="{{ $miniProduct->title }}">
                                    <img src="{{ $miniProduct->cover_url }}" alt="{{ $miniProduct->title }}" class="w-full h-full object-cover hover:scale-105 transition-transform" loading="lazy">
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div class="px-4 py-3 border-t border-zinc-100 flex items-center justify-between text-xs text-zinc-500">
                <div class="flex items-center gap-3 font-semibold">
                    <span><strong class="text-zinc-900">{{ $creator->published_products_count }}</strong> {{ __('librerías') }}</span>
                    {{-- <span><strong class="text-zinc-900">{{ $creator->followers_count }}</strong> {{ __('seguidores') }}</span> --}}
                </div>
                <a href="{{ $creator->profile_url }}" class="font-bold text-[#6fae2b] hover:underline">
                    {{ __('Ver perfil →') }}
                </a>
            </div>
            </div>
        </article>
    @endif
@empty
@endforelse
