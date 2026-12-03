<div 
    x-data="{ 
        open: false,
        unreadCount: {{ auth()->check() ? auth()->user()->unreadNotificationsCount() : 0 }},
        notifications: [],
        loading: false,
        pushEnabled: typeof Notification !== 'undefined' && Notification.permission === 'granted' && !!localStorage.getItem('edenti-fcm-token'),
        pushBusy: false,
        pushMessage: '',
        async loadNotifications() {
            try {
                this.loading = true;
                const res = await fetch('{{ route('notifications.unread-count') }}');
                const data = await res.json();
                this.unreadCount = data.unread_count;
                this.notifications = data.notifications;
                this.$nextTick(() => {
                    if (window.createIcons) window.createIcons();
                });
            } catch (e) {
                console.error(e);
            } finally {
                this.loading = false;
            }
        },
        handleRealtimeNotification(detail) {
            if (!detail) return;
            this.unreadCount = (parseInt(this.unreadCount, 10) || 0) + 1;
            const item = {
                id: detail.id || ('rt-' + Date.now()),
                title: detail.title || 'edenti',
                message: detail.message || '',
                action_url: detail.action_url || '{{ route('notifications.index') }}',
                icon: detail.icon || 'bell',
                time_ago: detail.created_at_human || '{{ __('ahora') }}',
                is_read: false,
            };
            this.notifications = [item, ...this.notifications.filter(n => n.id !== item.id)].slice(0, 15);
            this.$nextTick(() => {
                if (window.createIcons) window.createIcons();
            });
        },
        async togglePush() {
            if (!window.edentiPush || this.pushBusy) return;
            this.pushBusy = true;
            this.pushMessage = '';
            try {
                if (this.pushEnabled) {
                    await window.edentiPush.disable();
                    this.pushEnabled = false;
                    this.pushMessage = '{{ __('Notificaciones push desactivadas.') }}';
                } else {
                    const res = await window.edentiPush.enable();
                    if (res.ok) {
                        this.pushEnabled = true;
                        this.pushMessage = '{{ __('Notificaciones push activadas.') }}';
                    } else {
                        this.pushMessage = res.message || '{{ __('No se pudo activar push.') }}';
                    }
                }
            } finally {
                this.pushBusy = false;
            }
        },
        async markAllRead() {
            try {
                await fetch('{{ route('notifications.read-all') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });
                this.unreadCount = 0;
                this.notifications.forEach(n => n.is_read = true);
            } catch (e) {
                console.error(e);
            }
        }
    }" 
    x-init="loadNotifications()"
    @edenti-notification-received.window="handleRealtimeNotification($event.detail)"
    @edenti-push-status.window="pushEnabled = !!$event.detail.enabled"
    class="relative"
>
    <!-- Botón Campana -->
    <button 
        type="button" 
        @click="open = !open; if(open) loadNotifications()"
        class="relative p-2 rounded-full bg-white border border-zinc-200/90 text-zinc-700 hover:text-zinc-950 hover:border-zinc-400 transition-all cursor-pointer flex items-center justify-center w-9 h-9 md:w-10 md:h-10"
        title="{{ __('Notificaciones') }}"
    >
        <i data-lucide="bell" class="w-4 h-4 md:w-5 md:h-5"></i>

        <!-- Badge de no leídas -->
        <span 
            x-show="unreadCount > 0" 
            x-cloak
            x-text="unreadCount > 9 ? '9+' : unreadCount"
            class="absolute -top-1 -right-1 bg-[#8be836] text-zinc-950 font-black text-[10px] w-4 h-4 md:w-5 md:h-5 rounded-full flex items-center justify-center border-2 border-white"
        ></span>
    </button>

    <!-- Dropdown de Notificaciones -->
    <div 
        x-show="open" 
        @click.away="open = false"
        x-cloak 
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        class="absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-3xl border border-zinc-200/80 z-50 overflow-hidden text-zinc-900 shadow-xl"
        style="display: none;"
    >
        <div class="p-4 border-b border-zinc-100 flex items-center justify-between bg-zinc-50/50">
            <div class="flex items-center gap-2">
                <span class="text-sm font-black text-zinc-950">{{ __('Notificaciones') }}</span>
                <span 
                    x-show="unreadCount > 0" 
                    x-text="unreadCount" 
                    class="px-2 py-0.5 rounded-full bg-[#8be836]/30 text-zinc-950 font-bold text-[10px]"
                ></span>
            </div>
            
            <button 
                type="button" 
                x-show="unreadCount > 0"
                @click="markAllRead()"
                class="text-[11px] font-bold text-zinc-500 hover:text-zinc-950 cursor-pointer"
            >
                {{ __('Marcar leídas') }}
            </button>
        </div>

        <!-- Barra de Notificaciones Push (Firebase FCM) -->
        <div class="px-4 py-2.5 border-b border-zinc-100 bg-zinc-50/80 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 min-w-0">
                <i data-lucide="bell-ring" class="w-3.5 h-3.5 text-zinc-600 flex-shrink-0"></i>
                <span class="text-[11px] font-bold text-zinc-600 truncate">{{ __('Push en navegador (Firebase)') }}</span>
            </div>
            <button
                type="button"
                @click="togglePush()"
                :disabled="pushBusy"
                class="px-2.5 py-1 rounded-full text-[10px] font-black transition-all cursor-pointer flex-shrink-0"
                :class="pushEnabled ? 'bg-[#8be836] text-zinc-950' : 'bg-zinc-900 text-white hover:bg-zinc-800'"
                x-text="pushBusy ? '...' : (pushEnabled ? '{{ __('Activo') }}' : '{{ __('Activar') }}')"
            ></button>
        </div>
        <div x-show="pushMessage" x-text="pushMessage" class="px-4 py-1.5 text-[11px] font-medium text-zinc-600 bg-amber-50 border-b border-amber-100"></div>

        <div class="max-h-[360px] overflow-y-auto divide-y divide-zinc-100">
            <template x-if="loading && notifications.length === 0">
                <div class="p-6 text-center text-xs text-zinc-400">{{ __('Cargando avisos...') }}</div>
            </template>

            <template x-if="notifications.length === 0 && !loading">
                <div class="p-8 text-center space-y-1">
                    <i data-lucide="bell-off" class="w-8 h-8 text-zinc-300 mx-auto block mb-2"></i>
                    <p class="text-xs font-bold text-zinc-700">{{ __('No tienes notificaciones pendientes') }}</p>
                    <p class="text-[11px] text-zinc-400">{{ __('Aquí verás avisos de ventas, descuentos y novedades.') }}</p>
                </div>
            </template>

            <template x-for="item in notifications" :key="item.id">
                <a 
                    :href="item.action_url" 
                    class="block p-3.5 hover:bg-zinc-50 transition-colors"
                    :class="!item.is_read ? 'bg-[#8be836]/10' : ''"
                >
                    <div class="flex items-start gap-3">
                        <span class="w-8 h-8 rounded-xl bg-zinc-100 text-zinc-700 flex items-center justify-center flex-shrink-0 mt-0.5">
                            <i :data-lucide="item.icon || 'bell'" class="w-4 h-4"></i>
                        </span>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-1 mb-0.5">
                                <h4 class="text-xs font-black text-zinc-900 truncate" x-text="item.title"></h4>
                                <span class="text-[10px] text-zinc-400 flex-shrink-0" x-text="item.time_ago"></span>
                            </div>
                            <p class="text-xs text-zinc-600 line-clamp-2 leading-relaxed" x-text="item.message"></p>
                        </div>
                    </div>
                </a>
            </template>
        </div>

        <div class="p-3 border-t border-zinc-100 bg-zinc-50 text-center">
            <a href="{{ route('notifications.index') }}" class="text-xs font-black text-zinc-700 hover:text-zinc-950">
                {{ __('Ver todas las notificaciones →') }}
            </a>
        </div>
    </div>
</div>
