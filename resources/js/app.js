import Alpine from 'alpinejs';
import { createIcons, icons } from 'lucide';
import Swiper from 'swiper';
import { FreeMode, Mousewheel, Navigation } from 'swiper/modules';
import 'swiper/css';
import 'swiper/css/free-mode';
import './realtime';

window.Alpine = Alpine;

// Gestor global de tema Claro / Oscuro con persistencia en localStorage
const THEME_STORAGE_KEY = 'edenti-theme';

window.getEdentiTheme = () => {
    const current = document.documentElement.getAttribute('data-theme');
    if (current === 'dark' || current === 'light') {
        return current;
    }

    const stored = localStorage.getItem(THEME_STORAGE_KEY);
    if (stored === 'dark' || stored === 'light') {
        return stored;
    }

    return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
};

window.setEdentiTheme = (theme) => {
    const next = theme === 'dark' ? 'dark' : 'light';
    document.documentElement.setAttribute('data-theme', next);
    document.documentElement.classList.toggle('dark', next === 'dark');

    try {
        localStorage.setItem(THEME_STORAGE_KEY, next);
    } catch (e) {
        // Ignorar errores de almacenamiento privado
    }

    window.dispatchEvent(new CustomEvent('edenti-theme-changed', { detail: { theme: next } }));
};

window.toggleEdentiTheme = () => {
    const next = window.getEdentiTheme() === 'dark' ? 'light' : 'dark';
    window.setEdentiTheme(next);
    return next;
};

// Sincronizar entre pestañas abiertas
window.addEventListener('storage', (event) => {
    if (event.key === THEME_STORAGE_KEY && (event.newValue === 'dark' || event.newValue === 'light')) {
        document.documentElement.setAttribute('data-theme', event.newValue);
        document.documentElement.classList.toggle('dark', event.newValue === 'dark');
        window.dispatchEvent(new CustomEvent('edenti-theme-changed', { detail: { theme: event.newValue } }));
    }
});

// Safe icon renderer that strips data-lucide from rendered SVGs to prevent infinite mutation loops
window.createIcons = () => {
    try {
        createIcons({ icons });
        // Clean data-lucide attribute from generated SVGs so mutation observer doesn't loop
        document.querySelectorAll('svg[data-lucide]').forEach(el => el.removeAttribute('data-lucide'));
    } catch (e) {
        console.error('Lucide error:', e);
    }
};

window.lucide = { createIcons: window.createIcons };

// Helper ligero para alimentar el motor de recomendaciones con interacciones implícitas (previews/vistas)
window.trackEdentiInteraction = (eventName, targetType, targetId) => {
    if (!eventName || !targetType || !targetId) return;
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    fetch('/api/interactions', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': token,
            'Accept': 'application/json',
        },
        body: JSON.stringify({
            event: eventName,
            target_type: targetType,
            target_id: Number(targetId),
        }),
        keepalive: true,
    }).catch(() => {});
};

// Helpers globales para previews multimedia (compatibles con Alpine y contenido cargado por AJAX)
window.openMediaPreview = (detail) => {
    if (!detail || !detail.src) {
        return;
    }
    window.dispatchEvent(new CustomEvent('open-media-preview', { detail }));
};

window.playEdentiHoverVideo = (videoEl) => {
    if (!videoEl) return;
    videoEl.muted = true;
    const playPromise = videoEl.play();
    if (playPromise && typeof playPromise.catch === 'function') {
        playPromise.catch(() => {});
    }
};

window.stopEdentiHoverVideo = (videoEl) => {
    if (!videoEl) return;
    videoEl.pause();
    try {
        videoEl.currentTime = 0;
    } catch (e) {
        // Ignorar si los metadatos aún no cargan
    }
};

const runIcons = () => {
    const unrendered = document.querySelectorAll('i[data-lucide], span[data-lucide]');
    if (unrendered.length > 0) {
        window.createIcons();
    }
};

// Inicializador global de sliders horizontales de píldoras/pestañas con Swiper
window.initEdentiPillSwipers = () => {
    document.querySelectorAll('[data-pill-swiper]').forEach((wrapper) => {
        if (wrapper.dataset.swiperInitialized === '1') {
            return;
        }

        const swiperEl = wrapper.querySelector('.swiper');
        if (!swiperEl) {
            return;
        }

        const prevBtn = wrapper.querySelector('[data-swiper-prev]');
        const nextBtn = wrapper.querySelector('[data-swiper-next]');
        const spaceBetween = parseInt(wrapper.dataset.spaceBetween || '8', 10);

        const syncControls = (instance) => {
            if (!prevBtn || !nextBtn) {
                return;
            }

            if (instance.isLocked) {
                prevBtn.classList.add('hidden');
                prevBtn.classList.remove('inline-flex');
                nextBtn.classList.add('hidden');
                nextBtn.classList.remove('inline-flex');
                return;
            }

            prevBtn.classList.remove('hidden');
            prevBtn.classList.add('inline-flex');
            nextBtn.classList.remove('hidden');
            nextBtn.classList.add('inline-flex');

            prevBtn.classList.toggle('opacity-35', instance.isBeginning);
            prevBtn.classList.toggle('pointer-events-none', instance.isBeginning);
            nextBtn.classList.toggle('opacity-35', instance.isEnd);
            nextBtn.classList.toggle('pointer-events-none', instance.isEnd);
        };

        const instance = new Swiper(swiperEl, {
            modules: [FreeMode, Navigation, Mousewheel],
            slidesPerView: 'auto',
            spaceBetween,
            freeMode: {
                enabled: true,
                sticky: false,
                momentumBounce: true,
            },
            mousewheel: {
                forceToAxis: true,
                releaseOnEdges: true,
            },
            navigation: prevBtn && nextBtn ? {
                prevEl: prevBtn,
                nextEl: nextBtn,
            } : false,
            grabCursor: true,
            watchOverflow: true,
            observer: true,
            observeParents: true,
            preventClicks: true,
            preventClicksPropagation: true,
            on: {
                init(s) {
                    syncControls(s);
                },
                resize(s) {
                    syncControls(s);
                },
                slideChange(s) {
                    syncControls(s);
                },
                progress(s) {
                    syncControls(s);
                },
                fromEdge(s) {
                    syncControls(s);
                },
                reachBeginning(s) {
                    syncControls(s);
                },
                reachEnd(s) {
                    syncControls(s);
                },
                lock(s) {
                    syncControls(s);
                },
                unlock(s) {
                    syncControls(s);
                },
            },
        });

        // Enfocar automáticamente la píldora/pestaña activa si está fuera de vista
        const slides = Array.from(swiperEl.querySelectorAll('.swiper-slide'));
        const activeIndex = slides.findIndex((slide) => slide.querySelector('[data-active-pill="true"]'));
        if (activeIndex > 0) {
            instance.slideTo(Math.max(0, activeIndex - 1), 0);
            syncControls(instance);
        }

        wrapper.dataset.swiperInitialized = '1';
    });
};

document.addEventListener('DOMContentLoaded', () => {
    runIcons();
    window.initEdentiPillSwipers();
});
window.addEventListener('load', () => {
    runIcons();
    window.initEdentiPillSwipers();
});

// Observer debounced and only triggered if unrendered elements are found
let debounceTimer = null;
const observer = new MutationObserver(() => {
    if (debounceTimer) return;
    debounceTimer = setTimeout(() => {
        debounceTimer = null;
        runIcons();
    }, 60);
});

if (typeof document !== 'undefined' && document.documentElement) {
    observer.observe(document.documentElement, { childList: true, subtree: true });
}

Alpine.start();
