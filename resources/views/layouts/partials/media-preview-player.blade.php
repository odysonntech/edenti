<!-- Sistema Global de Previews Multimedia: Reproductor de Audio Flotante + Visor Modal de Video e Imágenes -->
<div
    x-data="{
        // Estado del reproductor de audio flotante
        audioPlaying: false,
        audioSrc: '',
        audioTitle: '',
        audioSubtitle: '',
        audioPoster: '',
        audioHref: '',
        audioMuted: false,
        audioObj: null,
        currentTime: 0,
        duration: 0,
        progress: 0,

        // Estado del visor modal (video / imagen)
        modalOpen: false,
        modalType: '', // 'video' | 'image'
        modalSrc: '',
        modalTitle: '',
        modalSubtitle: '',
        modalPoster: '',
        modalHref: '',
        imageZoomed: false,

        formatTime(seconds) {
            if (!seconds || isNaN(seconds)) return '0:00';
            const m = Math.floor(seconds / 60);
            const s = Math.floor(seconds % 60);
            return `${m}:${s < 10 ? '0' : ''}${s}`;
        },

        detectType(src, explicitType) {
            if (explicitType) return explicitType;
            if (!src) return 'audio';
            const clean = src.split('?')[0].toLowerCase();
            if (/\.(mp4|webm|mov|m4v|ogv)$/.test(clean)) return 'video';
            if (/\.(jpg|jpeg|png|webp|gif|avif|svg)$/.test(clean)) return 'image';
            return 'audio';
        },

        openPreview(detail) {
            if (!detail || !detail.src) return;
            const type = this.detectType(detail.src, detail.type);

            if (type === 'audio') {
                this.closeModal();
                this.playAudio(detail.src, detail.title || 'Demo Audio', detail.subtitle || '', detail.poster || '', detail.href || '');
                return;
            }

            // Si abrimos un video o imagen, pausamos el audio flotante si está sonando
            if (type === 'video' && this.audioObj && this.audioPlaying) {
                this.audioObj.pause();
                this.audioPlaying = false;
            }

            this.modalType = type;
            this.modalSrc = detail.src;
            this.modalTitle = detail.title || (type === 'video' ? 'Video Preview' : 'Vista Previa');
            this.modalSubtitle = detail.subtitle || '';
            this.modalPoster = detail.poster || '';
            this.modalHref = detail.href || '';
            this.imageZoomed = false;
            this.modalOpen = true;

            if (type === 'video') {
                this.$nextTick(() => {
                    const video = this.$refs.modalVideo;
                    if (video) {
                        video.currentTime = 0;
                        const p = video.play();
                        if (p && typeof p.catch === 'function') p.catch(() => {});
                    }
                    if (window.lucide && window.lucide.createIcons) window.lucide.createIcons();
                });
            } else {
                this.$nextTick(() => {
                    if (window.lucide && window.lucide.createIcons) window.lucide.createIcons();
                });
            }
        },

        closeModal() {
            const video = this.$refs.modalVideo;
            if (video) {
                video.pause();
                try { video.currentTime = 0; } catch (e) {}
            }
            this.modalOpen = false;
            this.modalSrc = '';
            this.modalType = '';
            this.imageZoomed = false;
        },

        playAudio(src, title, subtitle = '', poster = '', href = '') {
            // Si es el mismo audio, alternar play/pause
            if (this.audioObj && this.audioSrc === src) {
                this.toggleAudioPlay();
                return;
            }

            if (this.audioObj) {
                this.audioObj.pause();
            }

            this.audioSrc = src;
            this.audioTitle = title || 'Demo Audio';
            this.audioSubtitle = subtitle || '';
            this.audioPoster = poster || '';
            this.audioHref = href || '';
            this.currentTime = 0;
            this.duration = 0;
            this.progress = 0;

            this.audioObj = new Audio(src);
            this.audioObj.muted = this.audioMuted;
            this.audioObj.ontimeupdate = () => {
                this.currentTime = this.audioObj.currentTime;
                this.duration = this.audioObj.duration || 0;
                this.progress = this.duration > 0 ? (this.currentTime / this.duration) * 100 : 0;
            };
            this.audioObj.onended = () => {
                this.audioPlaying = false;
                this.progress = 0;
            };
            const playPromise = this.audioObj.play();
            if (playPromise && typeof playPromise.catch === 'function') {
                playPromise.catch(() => { this.audioPlaying = false; });
            }
            this.audioPlaying = true;
            this.$nextTick(() => {
                if (window.lucide && window.lucide.createIcons) window.lucide.createIcons();
            });
        },

        toggleAudioPlay() {
            if (!this.audioObj) return;
            if (this.audioPlaying) {
                this.audioObj.pause();
                this.audioPlaying = false;
            } else {
                const p = this.audioObj.play();
                if (p && typeof p.catch === 'function') p.catch(() => {});
                this.audioPlaying = true;
            }
        },

        toggleAudioMute() {
            this.audioMuted = !this.audioMuted;
            if (this.audioObj) {
                this.audioObj.muted = this.audioMuted;
            }
        },

        closeAudio() {
            if (this.audioObj) {
                this.audioObj.pause();
                this.audioObj = null;
            }
            this.audioSrc = '';
            this.audioPlaying = false;
            this.currentTime = 0;
            this.duration = 0;
            this.progress = 0;
        },

        seekAudio(event) {
            if (!this.audioObj || !this.duration) return;
            const rect = event.currentTarget.getBoundingClientRect();
            const clickX = event.clientX - rect.left;
            const percent = Math.max(0, Math.min(1, clickX / rect.width));
            this.audioObj.currentTime = percent * this.duration;
        }
    }"
    @play-sample.window="openPreview({ type: 'audio', src: $event.detail.src, title: $event.detail.title, subtitle: $event.detail.subtitle || '', poster: $event.detail.poster || '', href: $event.detail.href || '' })"
    @open-media-preview.window="openPreview($event.detail)"
    @keydown.escape.window="if (modalOpen) closeModal()"
>
    <!-- 1. REPRODUCTOR DE AUDIO GLOBAL FLOTANTE -->
    <div
        x-show="audioSrc"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-3"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-3"
        class="fixed bottom-5 right-5 z-50 bg-zinc-950 text-white px-4 py-3.5 rounded-3xl flex flex-col gap-2.5 border border-zinc-800 w-[calc(100vw-2.5rem)] max-w-sm"
        style="display: none;"
    >
        <div class="flex items-center gap-3">
            <button
                type="button"
                @click="toggleAudioPlay()"
                class="w-10 h-10 rounded-full bg-[#8be836] text-black flex items-center justify-center font-bold hover:scale-105 transition-transform flex-shrink-0 cursor-pointer"
                aria-label="Reproducir o pausar"
            >
                <span x-show="!audioPlaying" class="inline-flex items-center justify-center"><i data-lucide="play" class="w-4 h-4 fill-current"></i></span>
                <span x-show="audioPlaying" class="inline-flex items-center justify-center"><i data-lucide="pause" class="w-4 h-4 fill-current"></i></span>
            </button>

            <template x-if="audioPoster">
                <img :src="audioPoster" :alt="audioTitle" class="w-10 h-10 rounded-xl object-cover border border-zinc-800 flex-shrink-0">
            </template>

            <div class="truncate flex-1 min-w-0">
                <div class="flex items-center gap-1.5 text-[10px] uppercase font-bold text-zinc-400">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#8be836]" :class="audioPlaying ? 'animate-pulse' : 'opacity-40'"></span>
                    <span>Demo Audio</span>
                </div>
                <div class="text-xs font-bold truncate text-white" x-text="audioTitle"></div>
                <div x-show="audioSubtitle" class="text-[11px] text-zinc-400 truncate" x-text="audioSubtitle"></div>
            </div>

            <div class="flex items-center gap-1 flex-shrink-0">
                <a
                    x-show="audioHref"
                    :href="audioHref"
                    class="text-zinc-400 hover:text-[#8be836] p-1.5 inline-flex items-center justify-center"
                    title="Ver librería"
                >
                    <i data-lucide="arrow-up-right" class="w-4 h-4"></i>
                </a>
                <button
                    type="button"
                    @click="toggleAudioMute()"
                    class="text-zinc-400 hover:text-white p-1.5 inline-flex items-center justify-center cursor-pointer"
                    aria-label="Silenciar"
                >
                    <span x-show="!audioMuted"><i data-lucide="volume-2" class="w-4 h-4"></i></span>
                    <span x-show="audioMuted"><i data-lucide="volume-x" class="w-4 h-4 text-rose-400"></i></span>
                </button>
                <button
                    type="button"
                    @click="closeAudio()"
                    class="text-zinc-400 hover:text-white p-1.5 inline-flex items-center justify-center cursor-pointer"
                    aria-label="Cerrar reproductor"
                >
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
        </div>

        <div class="space-y-1">
            <div
                @click="seekAudio($event)"
                class="w-full h-1.5 bg-zinc-800 rounded-full overflow-hidden cursor-pointer relative"
            >
                <div class="h-full bg-[#8be836] rounded-full transition-all" :style="'width: ' + progress + '%'"></div>
            </div>
            <div class="flex justify-between items-center text-[10px] text-zinc-500 font-mono">
                <span x-text="formatTime(currentTime)"></span>
                <span x-text="formatTime(duration)"></span>
            </div>
        </div>
    </div>

    <!-- 2. VISOR MODAL GLOBAL PARA PREVIEW DE VIDEO E IMÁGENES -->
    <div
        x-show="modalOpen"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click.self="closeModal()"
        class="fixed inset-0 z-[70] flex items-center justify-center p-4 md:p-8 bg-black/85 backdrop-blur-md"
        style="display: none;"
        role="dialog"
        aria-modal="true"
    >
        <div class="w-full max-w-4xl bg-zinc-950 border border-zinc-800 rounded-[28px] overflow-hidden text-white flex flex-col max-h-[90vh]">
            <!-- Cabecera del Visor -->
            <div class="flex items-center justify-between gap-4 px-5 py-4 border-b border-zinc-800/90">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#8be836]/20 border border-[#8be836]/40 text-[#8be836] text-[10px] font-black uppercase tracking-wider flex-shrink-0">
                        <template x-if="modalType === 'video'">
                            <span class="inline-flex items-center gap-1"><i data-lucide="video" class="w-3.5 h-3.5"></i> Video Preview</span>
                        </template>
                        <template x-if="modalType === 'image'">
                            <span class="inline-flex items-center gap-1"><i data-lucide="image" class="w-3.5 h-3.5"></i> Vista Previa</span>
                        </template>
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-sm md:text-base font-black text-white truncate capitalize" x-text="modalTitle"></h3>
                        <p x-show="modalSubtitle" class="text-[11px] text-zinc-400 truncate" x-text="modalSubtitle"></p>
                    </div>
                </div>

                <div class="flex items-center gap-2 flex-shrink-0">
                    <template x-if="modalType === 'image'">
                        <button
                            type="button"
                            @click="imageZoomed = !imageZoomed"
                            class="px-3 py-1.5 rounded-full bg-zinc-900 hover:bg-zinc-800 border border-zinc-700 text-zinc-200 text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer"
                            title="Alternar zoom"
                        >
                            <i data-lucide="zoom-in" class="w-3.5 h-3.5" x-show="!imageZoomed"></i>
                            <i data-lucide="zoom-out" class="w-3.5 h-3.5" x-show="imageZoomed"></i>
                            <span x-text="imageZoomed ? 'Ajustar' : 'Zoom'"></span>
                        </button>
                    </template>

                    <a
                        x-show="modalHref"
                        :href="modalHref"
                        class="px-3.5 py-1.5 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 text-xs font-black inline-flex items-center gap-1.5 transition-colors"
                    >
                        <span>Ver Recurso</span>
                        <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                    </a>

                    <button
                        type="button"
                        @click="closeModal()"
                        class="w-9 h-9 rounded-full bg-zinc-900 hover:bg-zinc-800 border border-zinc-700 text-zinc-300 hover:text-white inline-flex items-center justify-center cursor-pointer"
                        aria-label="Cerrar vista previa"
                    >
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>

            <!-- Contenido Multimedia -->
            <div class="flex-1 overflow-auto bg-black flex items-center justify-center p-3 md:p-5">
                <!-- Reproductor de Video -->
                <template x-if="modalType === 'video' && modalSrc">
                    <video
                        x-ref="modalVideo"
                        :src="modalSrc"
                        :poster="modalPoster || ''"
                        controls
                        autoplay
                        playsinline
                        class="w-full max-h-[72vh] rounded-2xl bg-black outline-none"
                    >
                        Tu navegador no soporta la reproducción de video HTML5.
                    </video>
                </template>

                <!-- Visor de Imagen en Alta Resolución -->
                <template x-if="modalType === 'image' && modalSrc">
                    <div class="w-full flex items-center justify-center overflow-auto">
                        <img
                            :src="modalSrc"
                            :alt="modalTitle"
                            @click="imageZoomed = !imageZoomed"
                            :class="imageZoomed ? 'max-w-none w-auto max-h-none cursor-zoom-out scale-125 origin-center' : 'max-w-full max-h-[72vh] object-contain cursor-zoom-in'"
                            class="rounded-2xl transition-transform duration-200 select-none"
                        >
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>
