@props(['compact' => false])

<button
    type="button"
    x-data="{
        isDark: document.documentElement.getAttribute('data-theme') === 'dark',
        toggle() {
            const next = window.toggleEdentiTheme ? window.toggleEdentiTheme() : (this.isDark ? 'light' : 'dark');
            this.isDark = next === 'dark';
        }
    }"
    x-on:edenti-theme-changed.window="isDark = $event.detail.theme === 'dark'"
    @click="toggle()"
    :title="isDark ? {{ Js::from(__('Cambiar a modo claro')) }} : {{ Js::from(__('Cambiar a modo oscuro')) }}"
    :aria-label="isDark ? {{ Js::from(__('Cambiar a modo claro')) }} : {{ Js::from(__('Cambiar a modo oscuro')) }}"
    {{ $attributes->merge([
        'class' => ($compact
            ? 'p-2 w-9 h-9'
            : 'p-2 w-9 h-9 md:w-10 md:h-10'
        ) . ' rounded-full bg-white border border-zinc-200/90 text-zinc-700 hover:text-zinc-950 hover:border-zinc-400 transition-all cursor-pointer inline-flex items-center justify-center flex-shrink-0'
    ]) }}
>
    <span x-show="!isDark" class="inline-flex items-center justify-center">
        <i data-lucide="moon" class="w-4 h-4 md:w-5 md:h-5"></i>
    </span>
    <span x-show="isDark" x-cloak class="inline-flex items-center justify-center text-[#8be836]" style="display: none;">
        <i data-lucide="sun" class="w-4 h-4 md:w-5 md:h-5"></i>
    </span>
</button>
