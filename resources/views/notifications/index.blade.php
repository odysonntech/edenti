@extends('layouts.edenti')

@section('content')
<div
    x-data="{
        liveNotifications: [],
        prependLive(detail) {
            if (!detail) return;
            const id = detail.id || ('rt-' + Date.now());
            if (this.liveNotifications.some(n => n.id === id)) return;
            this.liveNotifications.unshift({
                id,
                title: detail.title || 'edenti',
                message: detail.message || '',
                action_url: detail.action_url || '',
                icon: detail.icon || 'bell',
                time_ago: detail.created_at_human || '{{ __('ahora') }}'
            });
            this.$nextTick(() => { if (window.createIcons) window.createIcons(); });
        }
    }"
    @edenti-notification-received.window="prependLive($event.detail)"
    class="bg-white rounded-[32px] p-6 md:p-10 border border-zinc-200/80 max-w-4xl mx-auto space-y-6"
>
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-zinc-100 pb-5">
        <div>
            <h1 class="text-3xl font-black text-zinc-950 tracking-tight flex items-center gap-2.5">
                <i data-lucide="bell" class="w-7 h-7 text-zinc-900"></i>
                <span>Centro de Notificaciones</span>
            </h1>
            <p class="text-xs text-zinc-500 mt-1">Mantente al día con tus ventas, créditos, descuentos, avisos legales y novedades.</p>
        </div>

        @if($unreadCount > 0)
            <form action="{{ route('notifications.read-all') }}" method="POST">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-full bg-zinc-100 hover:bg-zinc-200 text-zinc-800 text-xs font-bold transition-colors cursor-pointer">
                    Marcar todas como leídas ({{ $unreadCount }})
                </button>
            </form>
        @endif
    </div>

    <!-- Notificaciones recién llegadas en tiempo real (Apinator) -->
    <template x-if="liveNotifications.length > 0">
        <div class="divide-y divide-zinc-100 rounded-2xl border border-[#8be836]/40 bg-[#8be836]/10 overflow-hidden">
            <template x-for="notif in liveNotifications" :key="notif.id">
                <div class="py-4 px-4 flex items-start justify-between gap-4">
                    <div class="flex items-start gap-3.5 min-w-0">
                        <span class="w-10 h-10 rounded-2xl bg-white text-zinc-900 flex items-center justify-center flex-shrink-0 mt-0.5 border border-zinc-200">
                            <i :data-lucide="notif.icon || 'bell'" class="w-5 h-5"></i>
                        </span>
                        <div class="space-y-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="font-extrabold text-sm text-zinc-900" x-text="notif.title"></h3>
                                <span class="px-2 py-0.5 rounded-full bg-[#8be836] text-zinc-950 text-[10px] font-black uppercase tracking-wider">{{ __('En vivo') }}</span>
                                <span class="text-[11px] text-zinc-500 font-mono" x-text="notif.time_ago"></span>
                            </div>
                            <p class="text-xs text-zinc-700 leading-relaxed" x-text="notif.message"></p>
                        </div>
                    </div>
                    <template x-if="notif.action_url">
                        <a :href="notif.action_url" class="px-3.5 py-1.5 rounded-full bg-zinc-900 hover:bg-black text-white text-xs font-bold flex-shrink-0">
                            {{ __('Ver Detalle') }}
                        </a>
                    </template>
                </div>
            </template>
        </div>
    </template>

    @if($notifications->count() > 0)
        <div class="divide-y divide-zinc-100">
            @foreach($notifications as $notif)
                <div class="py-4.5 px-3 rounded-2xl flex items-start justify-between gap-4 transition-colors {{ !$notif->isRead() ? 'bg-[#8be836]/10' : 'hover:bg-zinc-50' }}">
                    <div class="flex items-start gap-3.5 min-w-0">
                        <span class="w-10 h-10 rounded-2xl bg-zinc-100 text-zinc-700 flex items-center justify-center flex-shrink-0 mt-0.5">
                            <i data-lucide="{{ $notif->lucide_icon }}" class="w-5 h-5"></i>
                        </span>
                        <div class="space-y-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="font-extrabold text-sm text-zinc-900">{{ $notif->title }}</h3>
                                @if(!$notif->isRead())
                                    <span class="px-2 py-0.5 rounded-full bg-[#8be836] text-zinc-950 text-[10px] font-black uppercase tracking-wider">Nueva</span>
                                @endif
                                <span class="text-[11px] text-zinc-400 font-mono">{{ $notif->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="text-xs text-zinc-700 leading-relaxed">{{ $notif->message }}</p>
                        </div>
                    </div>

                    <div class="flex-shrink-0 flex items-center gap-2">
                        @if($notif->action_url)
                            <a 
                                href="{{ $notif->action_url }}" 
                                class="px-3.5 py-1.5 rounded-full bg-zinc-900 hover:bg-black text-white text-xs font-bold transition-all "
                            >
                                Ver Detalle
                            </a>
                        @endif

                        @if(!$notif->isRead())
                            <form action="{{ route('notifications.read', $notif) }}" method="POST">
                                @csrf
                                <button type="submit" class="p-1.5 rounded-full hover:bg-zinc-200 text-zinc-400 hover:text-zinc-800 inline-flex items-center justify-center cursor-pointer" title="Marcar como leída">
                                    <i data-lucide="check" class="w-4 h-4"></i>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div class="pt-4">
            {{ $notifications->links() }}
        </div>
    @else
        <div class="text-center py-16 space-y-3">
            <div class="w-16 h-16 rounded-full bg-zinc-100 flex items-center justify-center mx-auto text-zinc-400">
                <i data-lucide="bell-off" class="w-7 h-7"></i>
            </div>
            <h3 class="text-base font-bold text-zinc-800">No tienes notificaciones registradas</h3>
            <p class="text-xs text-zinc-400 max-w-sm mx-auto">
                Cuando realices ventas, recibas créditos o haya anuncios de la plataforma, los verás aquí en tiempo real.
            </p>
        </div>
    @endif
</div>
@endsection
