@props([
    'creators',
    'selectedCreator' => null,
    'showAll' => true,
])

@if($creators->isNotEmpty())
    <x-pill-swiper :space-between="14" {{ $attributes->merge(['class' => 'w-full py-1']) }}>
        @if($showAll)
            @php $isAllActive = $selectedCreator === null; @endphp
            <div class="swiper-slide !w-auto">
                <a
                    href="{{ route('marketplace.following') }}"
                    @if($isAllActive) data-active-pill="true" @endif
                    class="group flex flex-col items-center gap-1.5 w-[74px] select-none cursor-pointer"
                    title="{{ __('Ver todos los creadores seguidos') }}"
                >
                    <div class="p-[2.5px] rounded-full transition-transform duration-200 group-hover:scale-105 {{ $isAllActive ? 'bg-gradient-to-tr from-[#8be836] via-emerald-400 to-lime-300' : 'bg-transparent' }}">
                        <div class="p-[2.5px] rounded-full {{ $isAllActive ? 'bg-white' : 'bg-transparent' }}">
                            <div class="w-[56px] h-[56px] rounded-full flex items-center justify-center transition-colors {{ $isAllActive ? 'bg-[#8be836] text-zinc-950' : 'bg-zinc-100 text-zinc-700 group-hover:bg-zinc-200' }}">
                                <i data-lucide="users" class="w-5 h-5"></i>
                            </div>
                        </div>
                    </div>
                    <span class="text-[11px] truncate max-w-[74px] text-center transition-colors {{ $isAllActive ? 'font-black text-zinc-950' : 'font-semibold text-zinc-500 group-hover:text-zinc-900' }}">
                        {{ __('Todos') }}
                    </span>
                </a>
            </div>
        @endif

        @foreach($creators as $creator)
            @php
                $isActive = $selectedCreator && $selectedCreator->id === $creator->id;
                $creatorSlug = $creator->username ?: $creator->id;
                $targetUrl = $isActive
                    ? route('marketplace.following')
                    : route('marketplace.following', ['creator' => $creatorSlug]);
                $displayHandle = $creator->username ? '@'.$creator->username : $creator->name;
                $hasLibraries = ((int) ($creator->published_products_count ?? 0)) > 0;
            @endphp
            <div class="swiper-slide !w-auto">
                <a
                    href="{{ $targetUrl }}"
                    @if($isActive) data-active-pill="true" @endif
                    class="group flex flex-col items-center gap-1.5 w-[74px] select-none cursor-pointer"
                    title="{{ $isActive ? __('Quitar filtro de :name', ['name' => $creator->name]) : __('Ver solo librerías de :name', ['name' => $creator->name]) }}"
                >
                    <div class="relative">
                        <div class="p-[2.5px] rounded-full transition-all duration-200 group-hover:scale-105 {{ $isActive ? 'bg-gradient-to-tr from-[#8be836] via-emerald-400 to-lime-300 scale-105' : 'bg-transparent' }}">
                            <div class="p-[2.5px] rounded-full {{ $isActive ? 'bg-white' : 'bg-transparent' }}">
                                <img
                                    src="{{ $creator->avatar_url }}"
                                    alt="{{ $creator->name }}"
                                    class="w-[56px] h-[56px] rounded-full object-cover bg-zinc-900 block"
                                    loading="lazy"
                                >
                            </div>
                        </div>

                        @if($isActive)
                            <span class="absolute -bottom-0.5 -right-0.5 w-5 h-5 rounded-full bg-[#8be836] text-zinc-950 border-2 border-white flex items-center justify-center">
                                <i data-lucide="check" class="w-3 h-3 stroke-[3]"></i>
                            </span>
                        @elseif($creator->isVerified())
                            <span class="absolute -bottom-0.5 -right-0.5 w-4 h-4 rounded-full bg-white flex items-center justify-center">
                                <x-verified-badge size="w-3.5 h-3.5" />
                            </span>
                        @endif
                    </div>

                    <span class="text-[11px] truncate max-w-[74px] text-center transition-colors {{ $isActive ? 'font-black text-[#6fae2b]' : 'font-semibold text-zinc-500 group-hover:text-zinc-900' }}">
                        {{ $displayHandle }}
                    </span>
                </a>
            </div>
        @endforeach
    </x-pill-swiper>
@endif
