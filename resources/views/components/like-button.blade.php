@props([
    'url',
    'liked' => false,
    'count' => 0,
    'size' => 'sm',
    'variant' => 'default',
    'showLabel' => false,
])

@php
    $isMd = $size === 'md';
    $padding = $isMd ? 'px-4 py-2 text-xs gap-1.5' : 'px-2.5 py-1 text-[11px] gap-1';
    $iconSize = $isMd ? 'w-4 h-4' : 'w-3.5 h-3.5';

    $targetType = null;
    $targetId = null;
    if (preg_match('#/(products|items)/(\d+)/like#', (string) $url, $matches)) {
        $targetType = $matches[1] === 'items' ? 'item' : 'product';
        $targetId = (int) $matches[2];
    }

    $unlikedClasses = match ($variant) {
        'hero' => 'bg-white/90 hover:bg-white border border-zinc-200 text-zinc-700 hover:text-rose-600',
        'lime' => 'bg-zinc-950/10 hover:bg-zinc-950/20 border border-zinc-950/15 text-zinc-950',
        default => 'bg-zinc-100 hover:bg-rose-50 border border-zinc-200/80 text-zinc-600 hover:text-rose-600 hover:border-rose-200',
    };

    $likedClasses = match ($variant) {
        'lime' => 'bg-zinc-950 border border-zinc-950 text-rose-400',
        default => 'bg-rose-50 border border-rose-200 text-rose-600',
    };
@endphp

@auth
    <button
        type="button"
        x-data="{
            liked: {{ $liked ? 'true' : 'false' }},
            count: {{ (int) $count }},
            busy: false,
            targetType: @js($targetType),
            targetId: @js($targetId),
            syncRealtime(detail) {
                if (!detail || !this.targetType || !this.targetId) return;
                if (detail.target_type === this.targetType && Number(detail.target_id) === Number(this.targetId)) {
                    this.count = parseInt(detail.likes_count, 10) || 0;
                    if (Number(detail.actor_id) === Number(window.EDENTI_USER_ID)) {
                        this.liked = !!detail.liked;
                    }
                }
            },
            async toggle() {
                if (this.busy) return;
                this.busy = true;
                const prevLiked = this.liked;
                const prevCount = this.count;
                this.liked = !this.liked;
                this.count = Math.max(0, this.count + (this.liked ? 1 : -1));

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
                        this.liked = !!data.liked;
                        this.count = parseInt(data.likes_count, 10) || 0;
                    }
                } catch (e) {
                    this.liked = prevLiked;
                    this.count = prevCount;
                } finally {
                    this.busy = false;
                }
            }
        }"
        @edenti-like-updated.window="syncRealtime($event.detail)"
        @click.stop.prevent="toggle()"
        :class="liked ? '{{ $likedClasses }}' : '{{ $unlikedClasses }}'"
        :aria-pressed="liked.toString()"
        :title="liked ? '{{ __('Quitar me gusta') }}' : '{{ __('Me gusta') }}'"
        {{ $attributes->merge(['class' => "inline-flex items-center justify-center rounded-full font-bold transition-all cursor-pointer select-none {$padding}"]) }}
    >
        <span class="inline-flex items-center" :class="liked ? '[&_svg]:fill-current' : ''">
            <i data-lucide="heart" class="{{ $iconSize }}"></i>
        </span>
        @if($showLabel)
            <span x-text="liked ? '{{ __('Te gusta') }}' : '{{ __('Me gusta') }}'"></span>
        @endif
        <span
            class="tabular-nums font-extrabold"
            @if($targetType === 'product' && $targetId) data-like-count-product="{{ $targetId }}" @endif
            @if($targetType === 'item' && $targetId) data-like-count-item="{{ $targetId }}" @endif
            x-text="count"
        >{{ (int) $count }}</span>
    </button>
@else
    <a
        href="{{ route('login') }}"
        title="{{ __('Inicia sesión para dar me gusta') }}"
        {{ $attributes->merge(['class' => "inline-flex items-center justify-center rounded-full font-bold transition-all {$padding} {$unlikedClasses}"]) }}
    >
        <i data-lucide="heart" class="{{ $iconSize }}"></i>
        @if($showLabel)
            <span>{{ __('Me gusta') }}</span>
        @endif
        <span
            class="tabular-nums font-extrabold"
            @if($targetType === 'product' && $targetId) data-like-count-product="{{ $targetId }}" @endif
            @if($targetType === 'item' && $targetId) data-like-count-item="{{ $targetId }}" @endif
        >{{ (int) $count }}</span>
    </a>
@endauth
