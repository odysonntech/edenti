@extends('layouts.edenti')

@section('content')
<div class="space-y-6 pb-12">

    <!-- BARRA SUPERIOR DE BÚSQUEDA Y RESULTADOS -->
    <div class="bg-white rounded-3xl p-6 md:p-8 border border-zinc-200/80">
        
        <!-- Formulario Principal de Búsqueda -->
        <form action="{{ route('search.index') }}" method="GET" class="space-y-4">
            <!-- Preservar pestaña activa -->
            @if($type !== 'all')
                <input type="hidden" name="type" value="{{ $type }}">
            @endif

            <div class="relative w-full">
                <span class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none text-zinc-400">
                    <i data-lucide="search" class="w-5 h-5"></i>
                </span>
                <input 
                    type="search" 
                    name="q" 
                    value="{{ $q }}" 
                    placeholder="{{ __('Buscar librerías, samples, sonidos, creadores...') }}" 
                    class="w-full bg-zinc-50 border border-zinc-200 rounded-full py-3.5 pl-12 pr-28 text-sm md:text-base font-medium focus:outline-none focus:bg-white focus:border-zinc-950 transition-all placeholder:text-zinc-400"
                    autofocus
                >
                <button 
                    type="submit" 
                    class="absolute inset-y-1.5 right-1.5 px-6 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs md:text-sm transition-all flex items-center gap-1.5 cursor-pointer"
                >
                    <span>{{ __('Buscar') }}</span>
                </button>
            </div>

            <!-- FILTROS DESPLEGABLES & ACCIONES RÁPIDAS -->
            <div class="pt-2 flex flex-wrap items-center justify-between gap-3 text-xs">
                
                <div class="flex flex-wrap items-center gap-2.5">
                    <!-- Filtro por Categoría -->
                    <div class="relative">
                        <select 
                            name="category" 
                            onchange="this.form.submit()" 
                            class="px-3.5 py-2 rounded-xl bg-zinc-100 hover:bg-zinc-200 text-zinc-800 font-bold border-0 outline-none cursor-pointer text-xs"
                        >
                            <option value="all">{{ __('Todas las Categorías') }}</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->slug }}" {{ $categorySlug === $cat->slug ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Filtro por Rango de Precio -->
                    <div class="relative">
                        <select 
                            name="price_range" 
                            onchange="this.form.submit()" 
                            class="px-3.5 py-2 rounded-xl bg-zinc-100 hover:bg-zinc-200 text-zinc-800 font-bold border-0 outline-none cursor-pointer text-xs"
                        >
                            <option value="all" {{ $priceRange === 'all' ? 'selected' : '' }}>{{ __('Cualquier Precio') }}</option>
                            <option value="free" {{ $priceRange === 'free' ? 'selected' : '' }}>{{ __('Gratis ($0)') }}</option>
                            <option value="under_20" {{ $priceRange === 'under_20' ? 'selected' : '' }}>{{ __('Menos de $20') }}</option>
                            <option value="20_to_50" {{ $priceRange === '20_to_50' ? 'selected' : '' }}>{{ __('De $20 a $50') }}</option>
                            <option value="over_50" {{ $priceRange === 'over_50' ? 'selected' : '' }}>{{ __('Más de $50') }}</option>
                        </select>
                    </div>

                    <!-- Ordenar por -->
                    <div class="relative">
                        <select 
                            name="sort" 
                            onchange="this.form.submit()" 
                            class="px-3.5 py-2 rounded-xl bg-zinc-100 hover:bg-zinc-200 text-zinc-800 font-bold border-0 outline-none cursor-pointer text-xs"
                        >
                            <option value="latest" {{ $sort === 'latest' ? 'selected' : '' }}>{{ __('Más recientes') }}</option>
                            <option value="popular" {{ $sort === 'popular' ? 'selected' : '' }}>{{ __('Más populares / Tendencias') }}</option>
                            <option value="price_asc" {{ $sort === 'price_asc' ? 'selected' : '' }}>{{ __('Precio: Menor a Mayor') }}</option>
                            <option value="price_desc" {{ $sort === 'price_desc' ? 'selected' : '' }}>{{ __('Precio: Mayor a Menor') }}</option>
                        </select>
                    </div>

                    <!-- Toggle Solo Creadores Verificados -->
                    <label class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-zinc-100 hover:bg-zinc-200 cursor-pointer font-bold text-zinc-800 transition-colors select-none">
                        <input 
                            type="checkbox" 
                            name="verified_only" 
                            value="1" 
                            {{ $verifiedOnly ? 'checked' : '' }} 
                            onchange="this.form.submit()"
                            class="w-3.5 h-3.5 rounded text-sky-600 focus:ring-0 border-zinc-300"
                        >
                        <x-verified-badge size="w-3.5 h-3.5" />
                        <span>{{ __('Solo Verificados') }}</span>
                    </label>
                </div>

                <!-- Botón de Limpiar Filtros -->
                @if($categorySlug || $priceRange !== 'all' || $verifiedOnly || $sort !== 'latest' || $q)
                    <a 
                        href="{{ route('search.index', ['type' => $type]) }}" 
                        class="px-3 py-1.5 rounded-xl text-zinc-500 hover:text-red-600 hover:bg-red-50 font-bold transition-colors flex items-center gap-1"
                    >
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        <span>{{ __('Limpiar Filtros') }}</span>
                    </a>
                @endif

            </div>
        </form>

        <!-- PESTAÑAS MULTI-ENTIDAD (Todo, Librerías, Ítems, Creadores) con Swiper -->
        @php
            $tabParams = request()->except(['page', 'type']);
        @endphp
        <div class="pt-6 border-t border-zinc-100 mt-6">
            <x-pill-swiper>
                <!-- Pestaña: Todo -->
                <div class="swiper-slide">
                    <a 
                        href="{{ route('search.index', array_merge($tabParams, ['type' => 'all'])) }}" 
                        @if($type === 'all') data-active-pill="true" @endif
                        class="px-4 py-2.5 rounded-2xl text-xs font-black transition-all flex items-center gap-2 whitespace-nowrap {{ $type === 'all' ? 'bg-zinc-950 text-white' : 'bg-zinc-100 text-zinc-600 hover:bg-zinc-200' }}"
                    >
                        <i data-lucide="layout-grid" class="w-4 h-4"></i>
                        <span>{{ __('Todo') }}</span>
                        <span class="px-2 py-0.5 rounded-full {{ $type === 'all' ? 'bg-zinc-800 text-zinc-200' : 'bg-zinc-200 text-zinc-700' }} text-[10px]">
                            {{ $counts['total'] }}
                        </span>
                    </a>
                </div>

                <!-- Pestaña: Librerías -->
                <div class="swiper-slide">
                    <a 
                        href="{{ route('search.index', array_merge($tabParams, ['type' => 'libraries'])) }}" 
                        @if($type === 'libraries') data-active-pill="true" @endif
                        class="px-4 py-2.5 rounded-2xl text-xs font-black transition-all flex items-center gap-2 whitespace-nowrap {{ $type === 'libraries' ? 'bg-zinc-950 text-white' : 'bg-zinc-100 text-zinc-600 hover:bg-zinc-200' }}"
                    >
                        <i data-lucide="folder-kanban" class="w-4 h-4"></i>
                        <span>{{ __('Librerías') }}</span>
                        <span class="px-2 py-0.5 rounded-full {{ $type === 'libraries' ? 'bg-zinc-800 text-zinc-200' : 'bg-zinc-200 text-zinc-700' }} text-[10px]">
                            {{ $counts['libraries'] }}
                        </span>
                    </a>
                </div>

                <!-- Pestaña: Ítems Individuales -->
                <div class="swiper-slide">
                    <a 
                        href="{{ route('search.index', array_merge($tabParams, ['type' => 'items'])) }}" 
                        @if($type === 'items') data-active-pill="true" @endif
                        class="px-4 py-2.5 rounded-2xl text-xs font-black transition-all flex items-center gap-2 whitespace-nowrap {{ $type === 'items' ? 'bg-zinc-950 text-white' : 'bg-zinc-100 text-zinc-600 hover:bg-zinc-200' }}"
                    >
                        <i data-lucide="music" class="w-4 h-4"></i>
                        <span>{{ __('Ítems Individuales') }}</span>
                        <span class="px-2 py-0.5 rounded-full {{ $type === 'items' ? 'bg-zinc-800 text-zinc-200' : 'bg-zinc-200 text-zinc-700' }} text-[10px]">
                            {{ $counts['items'] }}
                        </span>
                    </a>
                </div>

                <!-- Pestaña: Creadores / Usuarios -->
                <div class="swiper-slide">
                    <a 
                        href="{{ route('search.index', array_merge($tabParams, ['type' => 'users'])) }}" 
                        @if($type === 'users') data-active-pill="true" @endif
                        class="px-4 py-2.5 rounded-2xl text-xs font-black transition-all flex items-center gap-2 whitespace-nowrap {{ $type === 'users' ? 'bg-zinc-950 text-white' : 'bg-zinc-100 text-zinc-600 hover:bg-zinc-200' }}"
                    >
                        <i data-lucide="users" class="w-4 h-4"></i>
                        <span>{{ __('Creadores') }}</span>
                        <span class="px-2 py-0.5 rounded-full {{ $type === 'users' ? 'bg-zinc-800 text-zinc-200' : 'bg-zinc-200 text-zinc-700' }} text-[10px]">
                            {{ $counts['users'] }}
                        </span>
                    </a>
                </div>
            </x-pill-swiper>
        </div>

    </div>

    <!-- CONTENIDO SEGÚN LA PESTAÑA ACTIVA -->

    @if($type === 'all')
        <!-- ================= VISTA COMBINADA ("TODO") ================= -->

        <!-- 1. Creadores Coincidentes (Si hay) -->
        @if($users && $users->isNotEmpty())
            <div class="space-y-3">
                <div class="flex items-center justify-between px-2">
                    <h3 class="text-base font-black text-zinc-900 tracking-tight flex items-center gap-2">
                        <i data-lucide="users" class="w-4 h-4 text-zinc-600"></i>
                        <span>Creadores Coincidentes</span>
                    </h3>
                    @if($counts['users'] > 4)
                        <a href="{{ route('search.index', array_merge($tabParams, ['type' => 'users'])) }}" class="text-xs font-bold text-zinc-600 hover:text-black flex items-center gap-1">
                            <span>Ver los {{ $counts['users'] }} creadores</span>
                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                        </a>
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @include('search.partials.user-cards', ['users' => $users])
                </div>
            </div>
        @endif

        <!-- 2. Ítems Individuales Coincidentes (Si hay) -->
        @if($items && $items->isNotEmpty())
            <div class="space-y-3 pt-2">
                <div class="flex items-center justify-between px-2">
                    <h3 class="text-base font-black text-zinc-900 tracking-tight flex items-center gap-2">
                        <i data-lucide="music" class="w-4 h-4 text-zinc-600"></i>
                        <span>Ítems Individuales & Samples</span>
                    </h3>
                    @if($counts['items'] > 6)
                        <a href="{{ route('search.index', array_merge($tabParams, ['type' => 'items'])) }}" class="text-xs font-bold text-zinc-600 hover:text-black flex items-center gap-1">
                            <span>Ver los {{ $counts['items'] }} ítems</span>
                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                        </a>
                    @endif
                </div>

                <div class="space-y-2.5">
                    @include('search.partials.item-cards', ['items' => $items])
                </div>
            </div>
        @endif

        <!-- 3. Librerías y Packs con Scroll Infinito -->
        <div class="space-y-3 pt-2">
            <div class="flex items-center justify-between px-2">
                <h3 class="text-base font-black text-zinc-900 tracking-tight flex items-center gap-2">
                    <i data-lucide="folder-kanban" class="w-4 h-4 text-zinc-600"></i>
                    <span>Librerías y Packs Completos</span>
                </h3>
                <span class="text-xs font-bold text-zinc-400">
                    {{ $counts['libraries'] }} disponibles
                </span>
            </div>

            <!-- Grid de Librerías -->
            <div id="searchGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @include('search.partials.library-cards', ['libraries' => $libraries])
            </div>

            <!-- Scroll Infinito de Librerías -->
            <div id="infiniteScrollContainer" class="py-8 text-center" data-next-page="{{ $libraries->nextPageUrl() }}">
                <div id="infiniteScrollSpinner" class="hidden flex-col items-center justify-center gap-2 py-4">
                    <div class="w-7 h-7 border-3 border-zinc-300 border-t-[#8be836] rounded-full animate-spin"></div>
                    <span class="text-xs font-bold text-zinc-400">Cargando más librerías...</span>
                </div>
                <div id="infiniteScrollEnd" class="{{ $libraries->hasMorePages() ? 'hidden' : '' }} py-4 text-xs font-bold text-zinc-400">
                    @if($counts['libraries'] > 0)
                        <span class="inline-flex items-center gap-1.5"><i data-lucide="check" class="w-3.5 h-3.5"></i><span>Se han cargado todas las librerías encontradas</span></span>
                    @endif
                </div>
                <div id="infiniteScrollTrigger" class="h-4 w-full"></div>
            </div>
        </div>

    @elseif($type === 'libraries')
        <!-- ================= PESTAÑA: LIBRERÍAS ================= -->
        <div class="space-y-4">
            <div id="searchGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @include('search.partials.library-cards', ['libraries' => $libraries])
            </div>

            <div id="infiniteScrollContainer" class="py-8 text-center" data-next-page="{{ $libraries->nextPageUrl() }}">
                <div id="infiniteScrollSpinner" class="hidden flex-col items-center justify-center gap-2 py-4">
                    <div class="w-7 h-7 border-3 border-zinc-300 border-t-[#8be836] rounded-full animate-spin"></div>
                    <span class="text-xs font-bold text-zinc-400">Cargando más librerías...</span>
                </div>
                <div id="infiniteScrollEnd" class="{{ $libraries->hasMorePages() ? 'hidden' : '' }} py-4 text-xs font-bold text-zinc-400">
                    @if($libraries->total() > 0)
                        <span class="inline-flex items-center gap-1.5"><i data-lucide="check" class="w-3.5 h-3.5"></i><span>Fin de resultados de librerías</span></span>
                    @endif
                </div>
                <div id="infiniteScrollTrigger" class="h-4 w-full"></div>
            </div>
        </div>

    @elseif($type === 'items')
        <!-- ================= PESTAÑA: ÍTEMS INDIVIDUALES ================= -->
        <div class="space-y-4">
            <div id="searchGrid" class="space-y-3">
                @include('search.partials.item-cards', ['items' => $items])
            </div>

            <div id="infiniteScrollContainer" class="py-8 text-center" data-next-page="{{ $items->nextPageUrl() }}">
                <div id="infiniteScrollSpinner" class="hidden flex-col items-center justify-center gap-2 py-4">
                    <div class="w-7 h-7 border-3 border-zinc-300 border-t-[#8be836] rounded-full animate-spin"></div>
                    <span class="text-xs font-bold text-zinc-400">Cargando más ítems...</span>
                </div>
                <div id="infiniteScrollEnd" class="{{ $items->hasMorePages() ? 'hidden' : '' }} py-4 text-xs font-bold text-zinc-400">
                    @if($items->total() > 0)
                        <span class="inline-flex items-center gap-1.5"><i data-lucide="check" class="w-3.5 h-3.5"></i><span>Fin de resultados de ítems individuales</span></span>
                    @endif
                </div>
                <div id="infiniteScrollTrigger" class="h-4 w-full"></div>
            </div>
        </div>

    @elseif($type === 'users')
        <!-- ================= PESTAÑA: CREADORES ================= -->
        <div class="space-y-4">
            <div id="searchGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @include('search.partials.user-cards', ['users' => $users])
            </div>

            <div id="infiniteScrollContainer" class="py-8 text-center" data-next-page="{{ $users->nextPageUrl() }}">
                <div id="infiniteScrollSpinner" class="hidden flex-col items-center justify-center gap-2 py-4">
                    <div class="w-7 h-7 border-3 border-zinc-300 border-t-[#8be836] rounded-full animate-spin"></div>
                    <span class="text-xs font-bold text-zinc-400">Cargando más creadores...</span>
                </div>
                <div id="infiniteScrollEnd" class="{{ $users->hasMorePages() ? 'hidden' : '' }} py-4 text-xs font-bold text-zinc-400">
                    @if($users->total() > 0)
                        <span class="inline-flex items-center gap-1.5"><i data-lucide="check" class="w-3.5 h-3.5"></i><span>Fin de resultados de creadores</span></span>
                    @endif
                </div>
                <div id="infiniteScrollTrigger" class="h-4 w-full"></div>
            </div>
        </div>
    @endif

</div>

@push('scripts')
<script>
// Motor de Scroll Infinito Inteligente Multi-Pestaña
(function initSearchInfiniteScroll() {
    const trigger = document.getElementById('infiniteScrollTrigger');
    const container = document.getElementById('infiniteScrollContainer');
    const grid = document.getElementById('searchGrid');
    const spinner = document.getElementById('infiniteScrollSpinner');
    const endMsg = document.getElementById('infiniteScrollEnd');

    if (!trigger || !container || !grid) return;

    let nextPageUrl = container.getAttribute('data-next-page');
    let isLoading = false;

    if (!nextPageUrl) {
        return;
    }

    const loadMore = () => {
        if (!nextPageUrl || isLoading) return;

        isLoading = true;
        if (spinner) spinner.classList.remove('hidden');

        fetch(nextPageUrl, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-Infinite-Scroll': '1'
            }
        })
        .then(res => res.json())
        .then(data => {
            isLoading = false;
            if (spinner) spinner.classList.add('hidden');

            if (data.html) {
                const tempDiv = document.createElement('div');
                tempDiv.innerHTML = data.html;

                while (tempDiv.firstChild) {
                    grid.appendChild(tempDiv.firstChild);
                }

                if (window.lucide && window.lucide.createIcons) {
                    window.lucide.createIcons();
                }
            }

            nextPageUrl = data.next_page_url;
            container.setAttribute('data-next-page', nextPageUrl || '');

            if (!data.has_more) {
                if (endMsg) endMsg.classList.remove('hidden');
                observer.disconnect();
            }
        })
        .catch(err => {
            isLoading = false;
            if (spinner) spinner.classList.add('hidden');
            console.error('Error al cargar resultados adicionales:', err);
        });
    };

    const observer = new IntersectionObserver((entries) => {
        if (entries[0].isIntersecting) {
            loadMore();
        }
    }, { rootMargin: '250px' });

    observer.observe(trigger);
})();
</script>
@endpush
@endsection
