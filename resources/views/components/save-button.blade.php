@props([
    'productId' => null,
    'itemId' => null,
    'url',
    'saved' => false,
    'count' => 0,
    'size' => 'sm',
    'variant' => 'default',
    'showLabel' => false,
    'showCount' => true,
])

@php
    $isMd = $size === 'md';
    $padding = $isMd ? 'px-4 py-2 text-xs gap-1.5' : ($showCount || $showLabel ? 'px-2.5 py-1 text-[11px] gap-1' : 'p-1.5 text-[11px]');
    $iconSize = $isMd ? 'w-4 h-4' : 'w-3.5 h-3.5';

    $targetType = null;
    $targetId = null;

    if ($itemId !== null) {
        $targetType = 'item';
        $targetId = (int) $itemId;
    } elseif ($productId !== null) {
        $targetType = 'product';
        $targetId = (int) $productId;
    } elseif (preg_match('#/(products|items)/(\d+)/save#', (string) $url, $matches)) {
        $targetType = $matches[1] === 'items' ? 'item' : 'product';
        $targetId = (int) $matches[2];
    }

    $unsavedClasses = match ($variant) {
        'hero' => 'bg-white/90 hover:bg-white border border-zinc-200 text-zinc-700 hover:text-amber-700',
        'lime' => 'bg-zinc-950/10 hover:bg-zinc-950/20 border border-zinc-950/15 text-zinc-950',
        default => 'bg-zinc-100 hover:bg-amber-50 border border-zinc-200/80 text-zinc-600 hover:text-amber-700 hover:border-amber-200',
    };

    $savedClasses = match ($variant) {
        'lime' => 'bg-zinc-950 border border-zinc-950 text-amber-400',
        default => 'bg-amber-50 border border-amber-300 text-amber-700',
    };

    $saveActionLabel = $targetType === 'item' ? __('Guardar ítem') : __('Guardar librería');
@endphp

@auth
    <button
        type="button"
        x-data="{
            saved: {{ $saved ? 'true' : 'false' }},
            count: {{ (int) $count }},
            busy: false,
            targetType: @js($targetType),
            targetId: @js($targetId),
            syncRealtime(detail) {
                if (!detail || !this.targetType || !this.targetId) return;
                const detailType = detail.target_type || 'product';
                const detailId = detail.target_id ?? detail.product_id;
                if (detailType === this.targetType && Number(detailId) === Number(this.targetId)) {
                    this.count = parseInt(detail.saves_count, 10) || 0;
                    if (Number(detail.actor_id) === Number(window.EDENTI_USER_ID)) {
                        this.saved = !!detail.saved;
                    }
                }
            },
            async toggle() {
                if (this.busy) return;
                this.busy = true;
                const prevSaved = this.saved;
                const prevCount = this.count;
                this.saved = !this.saved;
                this.count = Math.max(0, this.count + (this.saved ? 1 : -1));

                try {
                    const res = await fetch('{{ $url }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '{{ csrf_token() }}',
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    if (!res.ok) throw new Error('Request failed');
                    const data = await res.json();
                    if (data.success) {
                        this.saved = !!data.saved;
                        this.count = parseInt(data.saves_count, 10) || 0;
                    }
                } catch (e) {
                    this.saved = prevSaved;
                    this.count = prevCount;
                } finally {
                    this.busy = false;
                }
            }
        }"
        @edenti-save-updated.window="syncRealtime($event.detail)"
        @click.stop.prevent="toggle()"
        :class="saved ? '{{ $savedClasses }}' : '{{ $unsavedClasses }}'"
        :aria-pressed="saved.toString()"
        :title="saved ? '{{ __('Quitar de guardados') }}' : '{{ $saveActionLabel }}'"
        {{ $attributes->merge(['class' => "inline-flex items-center justify-center rounded-full font-bold transition-all cursor-pointer select-none {$padding}"]) }}
    >
        <span class="inline-flex items-center" :class="saved ? '[&_svg]:fill-current' : ''">
            <i data-lucide="bookmark" class="{{ $iconSize }}"></i>
        </span>
        @if($showLabel)
            <span x-text="saved ? '{{ __('Guardado') }}' : '{{ __('Guardar') }}'"></span>
        @endif
        @if($showCount)
            <span
                class="tabular-nums font-extrabold"
                @if($targetType === 'product' && $targetId) data-save-count-product="{{ $targetId }}" @endif
                @if($targetType === 'item' && $targetId) data-save-count-item="{{ $targetId }}" @endif
                x-text="count"
            >{{ (int) $count }}</span>
        @endif
    </button>
@else
    <a
        href="{{ route('login') }}"
        title="{{ __('Inicia sesión para guardar') }}"
        {{ $attributes->merge(['class' => "inline-flex items-center justify-center rounded-full font-bold transition-all {$padding} {$unsavedClasses}"]) }}
    >
        <i data-lucide="bookmark" class="{{ $iconSize }}"></i>
        @if($showLabel)
            <span>{{ __('Guardar') }}</span>
        @endif
        @if($showCount)
            <span
                class="tabular-nums font-extrabold"
                @if($targetType === 'product' && $targetId) data-save-count-product="{{ $targetId }}" @endif
                @if($targetType === 'item' && $targetId) data-save-count-item="{{ $targetId }}" @endif
            >{{ (int) $count }}</span>
        @endif
    </a>
@endauth
