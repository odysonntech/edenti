import { Apinator } from '@apinator/client';
import { initializeApp, getApps } from 'firebase/app';
import { getMessaging, getToken, onMessage, isSupported as isMessagingSupported } from 'firebase/messaging';

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function showEdentiToast({ title, message, actionUrl = null, icon = 'bell' }) {
    const container = document.getElementById('edenti-realtime-toasts');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = 'pointer-events-auto w-80 sm:w-96 bg-zinc-950 text-white border border-zinc-800 rounded-2xl p-4 shadow-2xl flex items-start gap-3 transition-all duration-300 translate-y-2 opacity-0';
    toast.innerHTML = `
        <div class="w-9 h-9 rounded-xl bg-[#8be836]/20 text-[#8be836] flex items-center justify-center flex-shrink-0">
            <i data-lucide="${icon || 'bell'}" class="w-4 h-4"></i>
        </div>
        <div class="flex-1 min-w-0">
            <p class="text-xs font-black text-white truncate"></p>
            <p class="text-xs text-zinc-300 mt-0.5 line-clamp-2 leading-relaxed"></p>
            ${actionUrl ? '<a class="inline-block mt-2 text-[11px] font-bold text-[#8be836] hover:underline">Ver ahora →</a>' : ''}
        </div>
        <button type="button" class="text-zinc-500 hover:text-white p-1 cursor-pointer" aria-label="Cerrar">
            <i data-lucide="x" class="w-4 h-4"></i>
        </button>
    `;

    toast.querySelector('p.font-black').textContent = title || 'edenti';
    toast.querySelector('p.text-zinc-300').textContent = message || '';
    if (actionUrl) {
        toast.querySelector('a').href = actionUrl;
    }

    const closeBtn = toast.querySelector('button');
    const dismiss = () => {
        toast.classList.add('opacity-0', 'translate-y-2');
        setTimeout(() => toast.remove(), 250);
    };
    closeBtn.addEventListener('click', dismiss);

    container.appendChild(toast);
    if (window.createIcons) window.createIcons();

    requestAnimationFrame(() => {
        toast.classList.remove('opacity-0', 'translate-y-2');
    });

    setTimeout(dismiss, 6500);
}

window.showEdentiToast = showEdentiToast;

function updateOnlineUsersDom(count) {
    document.querySelectorAll('[data-online-users-count]').forEach((el) => {
        el.textContent = String(Math.max(0, Number(count) || 0));
    });
    window.dispatchEvent(new CustomEvent('edenti-online-users', { detail: { count: Math.max(0, Number(count) || 0) } }));
}

function updateLikeDom(payload) {
    if (!payload) return;
    const selector = payload.target_type === 'item'
        ? `[data-like-count-item="${payload.target_id}"]`
        : `[data-like-count-product="${payload.target_id}"]`;

    document.querySelectorAll(selector).forEach((el) => {
        el.textContent = String(payload.likes_count ?? 0);
    });

    window.dispatchEvent(new CustomEvent('edenti-like-updated', { detail: payload }));
}

function updateSaveDom(payload) {
    if (!payload) return;
    const isItem = payload.target_type === 'item';
    const targetId = payload.target_id ?? payload.product_id;
    const selector = isItem
        ? `[data-save-count-item="${targetId}"]`
        : `[data-save-count-product="${targetId}"]`;

    document.querySelectorAll(selector).forEach((el) => {
        el.textContent = String(payload.saves_count ?? 0);
    });

    window.dispatchEvent(new CustomEvent('edenti-save-updated', { detail: payload }));
}

function parsePayload(raw) {
    if (typeof raw === 'string') {
        try {
            return JSON.parse(raw);
        } catch {
            return {};
        }
    }
    return raw || {};
}

class EdentiRealtimeManager {
    constructor() {
        this.client = null;
        this.presenceChannel = null;
        this.subscribedProducts = new Set();
    }

    init() {
        const cfg = window.EDENTI_REALTIME;
        if (!cfg || !cfg.enabled || !cfg.key) {
            updateOnlineUsersDom(0);
            return;
        }

        try {
            this.client = new Apinator({
                cluster: cfg.cluster || 'us',
                appKey: cfg.key,
                authEndpoint: cfg.authEndpoint || '/apinator/auth',
                authHeaders: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'Accept': 'application/json',
                },
            });

            this.client.connect();

            // Canal global del sistema (desconexión remota desde Admin, broadcasts, likes/saves globales)
            const systemChannel = this.client.subscribe(cfg.systemChannel || 'edenti-system');
            systemChannel.bind('socket.disabled', () => {
                this.disconnect();
                if (window.EDENTI_REALTIME) {
                    window.EDENTI_REALTIME.enabled = false;
                }
                updateOnlineUsersDom(0);
                window.dispatchEvent(new CustomEvent('edenti-realtime-status', { detail: { enabled: false } }));
            });

            systemChannel.bind('notification.broadcast', (raw) => {
                const data = parsePayload(raw);
                window.dispatchEvent(new CustomEvent('edenti-notification-received', { detail: data }));
                showEdentiToast({
                    title: data.title,
                    message: data.message,
                    actionUrl: data.action_url,
                    icon: data.icon || 'megaphone',
                });
            });

            systemChannel.bind('like.updated', (raw) => updateLikeDom(parsePayload(raw)));
            systemChannel.bind('save.updated', (raw) => updateSaveDom(parsePayload(raw)));

            // Canal de presencia global para conteo de usuarios conectados en tiempo real
            const presenceName = cfg.presenceChannel || 'presence-edenti-online';
            this.presenceChannel = this.client.subscribe(presenceName);

            const syncPresenceCount = () => {
                if (this.presenceChannel && typeof this.presenceChannel.memberCount === 'number') {
                    updateOnlineUsersDom(this.presenceChannel.memberCount);
                }
            };

            this.presenceChannel.bind('realtime:subscription_succeeded', syncPresenceCount);
            this.presenceChannel.bind('realtime:member_added', syncPresenceCount);
            this.presenceChannel.bind('realtime:member_removed', syncPresenceCount);

            // Canal privado de notificaciones del usuario autenticado
            if (cfg.userChannel) {
                const userChannel = this.client.subscribe(cfg.userChannel);
                userChannel.bind('notification.created', (raw) => {
                    const data = parsePayload(raw);
                    window.dispatchEvent(new CustomEvent('edenti-notification-received', { detail: data }));
                    showEdentiToast({
                        title: data.title,
                        message: data.message,
                        actionUrl: data.action_url,
                        icon: data.icon || 'bell',
                    });
                });
            }

            // Suscribir automáticamente si estamos en la vista de una librería
            const productPageEl = document.querySelector('[data-edenti-product-id]');
            if (productPageEl) {
                const productId = productPageEl.getAttribute('data-edenti-product-id');
                if (productId) {
                    this.subscribeProduct(productId);
                }
            }
        } catch (err) {
            console.warn('Apinator realtime init warning:', err);
        }
    }

    subscribeProduct(productId) {
        if (!this.client || !productId || this.subscribedProducts.has(String(productId))) {
            return;
        }
        this.subscribedProducts.add(String(productId));

        const channel = this.client.subscribe(`product.${productId}`);
        channel.bind('like.updated', (raw) => updateLikeDom(parsePayload(raw)));
        channel.bind('save.updated', (raw) => updateSaveDom(parsePayload(raw)));
        channel.bind('comment.created', (raw) => {
            window.dispatchEvent(new CustomEvent('edenti-comment-created', { detail: parsePayload(raw) }));
        });
        channel.bind('comment.deleted', (raw) => {
            window.dispatchEvent(new CustomEvent('edenti-comment-deleted', { detail: parsePayload(raw) }));
        });
    }

    disconnect() {
        if (this.client) {
            try {
                this.client.disconnect();
            } catch {
                // ignore
            }
            this.client = null;
            this.presenceChannel = null;
            this.subscribedProducts.clear();
        }
    }
}

const realtimeManager = new EdentiRealtimeManager();
window.edentiRealtime = realtimeManager;

// Firebase Cloud Messaging (Web Push)
const FCM_TOKEN_KEY = 'edenti-fcm-token';

class EdentiFirebasePush {
    constructor() {
        this.messaging = null;
        this.initialized = false;
    }

    isConfigured() {
        const cfg = window.EDENTI_FIREBASE;
        return Boolean(cfg && cfg.configured && cfg.apiKey && cfg.projectId && cfg.messagingSenderId && cfg.appId);
    }

    permission() {
        if (typeof Notification === 'undefined') return 'unsupported';
        return Notification.permission;
    }

    async initForeground() {
        if (this.initialized || !this.isConfigured() || !window.EDENTI_USER_ID) {
            return;
        }

        try {
            const supported = await isMessagingSupported();
            if (!supported) return;

            const cfg = window.EDENTI_FIREBASE;
            const app = getApps().length ? getApps()[0] : initializeApp({
                apiKey: cfg.apiKey,
                authDomain: cfg.authDomain,
                projectId: cfg.projectId,
                storageBucket: cfg.storageBucket,
                messagingSenderId: cfg.messagingSenderId,
                appId: cfg.appId,
            });

            this.messaging = getMessaging(app);
            this.initialized = true;

            onMessage(this.messaging, (payload) => {
                const title = payload.notification?.title || payload.data?.title || 'edenti';
                const message = payload.notification?.body || payload.data?.body || '';
                const actionUrl = payload.fcmOptions?.link || payload.data?.action_url || '/notifications';
                showEdentiToast({ title, message, actionUrl, icon: 'bell-ring' });
            });

            if (this.permission() === 'granted') {
                await this.syncToken(false);
            }
        } catch (err) {
            console.warn('Firebase messaging init warning:', err);
        }
    }

    async enable() {
        if (!window.EDENTI_USER_ID) {
            return { ok: false, message: 'Inicia sesión para activar notificaciones push.' };
        }

        if (!this.isConfigured()) {
            return { ok: false, message: 'Firebase aún no está configurado en el servidor.' };
        }

        if (typeof Notification === 'undefined') {
            return { ok: false, message: 'Tu navegador no soporta notificaciones push.' };
        }

        const permission = await Notification.requestPermission();
        if (permission !== 'granted') {
            return { ok: false, message: 'Permiso de notificaciones denegado en el navegador.' };
        }

        await this.initForeground();
        return await this.syncToken(true);
    }

    async syncToken(showFeedback = false) {
        if (!this.messaging) {
            return { ok: false, message: 'Servicio de mensajería no disponible en este navegador.' };
        }

        try {
            const registration = await navigator.serviceWorker.register('/firebase-messaging-sw.js');
            const vapidKey = window.EDENTI_FIREBASE?.vapidKey || undefined;
            const token = await getToken(this.messaging, {
                vapidKey,
                serviceWorkerRegistration: registration,
            });

            if (!token) {
                return { ok: false, message: 'No se pudo obtener el token push de Firebase.' };
            }

            const res = await fetch('/push/tokens', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ token }),
            });

            if (res.ok) {
                localStorage.setItem(FCM_TOKEN_KEY, token);
                window.dispatchEvent(new CustomEvent('edenti-push-status', { detail: { enabled: true } }));
                if (showFeedback) {
                    showEdentiToast({
                        title: 'Notificaciones push activadas',
                        message: 'Recibirás alertas en tiempo real incluso con la pestaña cerrada.',
                        icon: 'bell-ring',
                    });
                }
                return { ok: true, token };
            }

            return { ok: false, message: 'No se pudo guardar el token push.' };
        } catch (err) {
            console.warn('FCM token sync error:', err);
            return { ok: false, message: err?.message || 'Error al activar Firebase Push.' };
        }
    }

    async disable() {
        const token = localStorage.getItem(FCM_TOKEN_KEY);
        if (token) {
            await fetch('/push/tokens', {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ token }),
            }).catch(() => {});
            localStorage.removeItem(FCM_TOKEN_KEY);
        }
        window.dispatchEvent(new CustomEvent('edenti-push-status', { detail: { enabled: false } }));
        return { ok: true };
    }
}

const firebasePush = new EdentiFirebasePush();
window.edentiPush = firebasePush;

document.addEventListener('DOMContentLoaded', () => {
    realtimeManager.init();
    firebasePush.initForeground();
});
