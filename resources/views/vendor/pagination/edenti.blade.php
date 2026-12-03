@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Paginación') }}" class="w-full pt-2">
        {{-- Móvil: Anterior / Página actual / Siguiente --}}
        <div class="flex items-center justify-between gap-3 sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-zinc-50 border border-zinc-200/80 text-xs font-bold text-zinc-400 opacity-50 cursor-not-allowed select-none">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                    <span>{{ __('Anterior') }}</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-zinc-100 hover:bg-zinc-200 border border-zinc-200/80 text-xs font-bold text-zinc-700 hover:text-zinc-950 transition-colors">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                    <span>{{ __('Anterior') }}</span>
                </a>
            @endif

            <span class="text-xs font-bold text-zinc-500 tabular-nums">
                {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}
            </span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-zinc-100 hover:bg-zinc-200 border border-zinc-200/80 text-xs font-bold text-zinc-700 hover:text-zinc-950 transition-colors">
                    <span>{{ __('Siguiente') }}</span>
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </a>
            @else
                <span class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-zinc-50 border border-zinc-200/80 text-xs font-bold text-zinc-400 opacity-50 cursor-not-allowed select-none">
                    <span>{{ __('Siguiente') }}</span>
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </span>
            @endif
        </div>

        {{-- Escritorio: Resumen a la izquierda + Píldoras a la derecha --}}
        <div class="hidden sm:flex sm:items-center sm:justify-between gap-4 flex-wrap">
            <p class="text-xs font-medium text-zinc-500 tabular-nums">
                @if ($paginator->firstItem())
                    {{ __('Mostrando') }}
                    <span class="font-extrabold text-zinc-900">{{ $paginator->firstItem() }}</span>
                    {{ __('a') }}
                    <span class="font-extrabold text-zinc-900">{{ $paginator->lastItem() }}</span>
                    {{ __('de') }}
                    <span class="font-extrabold text-zinc-900">{{ $paginator->total() }}</span>
                    {{ __('resultados') }}
                @else
                    {{ $paginator->count() }} {{ __('resultados') }}
                @endif
            </p>

            <div class="inline-flex items-center gap-1.5 flex-wrap">
                {{-- Botón Anterior --}}
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" aria-label="{{ __('Anterior') }}" class="w-9 h-9 rounded-full inline-flex items-center justify-center bg-zinc-50 border border-zinc-200/80 text-zinc-400 opacity-50 cursor-not-allowed select-none">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('Anterior') }}" class="w-9 h-9 rounded-full inline-flex items-center justify-center bg-zinc-100 hover:bg-zinc-200 border border-zinc-200/80 text-zinc-700 hover:text-zinc-950 transition-colors">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                    </a>
                @endif

                {{-- Números de página --}}
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span aria-disabled="true" class="px-2 text-xs font-bold text-zinc-400 select-none">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="min-w-[36px] h-9 px-3 rounded-full inline-flex items-center justify-center text-xs font-black tabular-nums bg-[#8be836] text-zinc-950 border border-[#8be836] select-none">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $url }}" aria-label="{{ __('Ir a la página :page', ['page' => $page]) }}" class="min-w-[36px] h-9 px-3 rounded-full inline-flex items-center justify-center text-xs font-bold tabular-nums bg-zinc-100 hover:bg-zinc-200 border border-zinc-200/80 text-zinc-700 hover:text-zinc-950 transition-colors">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                {{-- Botón Siguiente --}}
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('Siguiente') }}" class="w-9 h-9 rounded-full inline-flex items-center justify-center bg-zinc-100 hover:bg-zinc-200 border border-zinc-200/80 text-zinc-700 hover:text-zinc-950 transition-colors">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                    </a>
                @else
                    <span aria-disabled="true" aria-label="{{ __('Siguiente') }}" class="w-9 h-9 rounded-full inline-flex items-center justify-center bg-zinc-50 border border-zinc-200/80 text-zinc-400 opacity-50 cursor-not-allowed select-none">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                    </span>
                @endif
            </div>
        </div>
    </nav>
@endif
