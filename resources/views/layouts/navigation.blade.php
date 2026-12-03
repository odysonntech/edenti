<nav x-data="{ open: false }" class="sticky top-0 z-40 bg-[#ebeeed]/95 backdrop-blur-md border-b border-zinc-200/60">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex items-center">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('home') }}" class="text-2xl font-black tracking-tight text-zinc-950 hover:opacity-80 transition-opacity">
                        <x-application-logo />
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-2 sm:ms-8 sm:flex items-center">
                    <x-nav-link :href="route('home')" :active="request()->routeIs('home') || request()->routeIs('dashboard')">
                        Marketplace
                    </x-nav-link>
                    <x-nav-link :href="route('library.index')" :active="request()->routeIs('library.*')">
                        Mi Librería
                    </x-nav-link>
                    <x-nav-link :href="route('wallet.index')" :active="request()->routeIs('wallet.*')">
                        Créditos
                    </x-nav-link>
                    <x-nav-link :href="route('creator.sales')" :active="request()->routeIs('creator.*')">
                        Estudio Creador
                    </x-nav-link>
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6 gap-2.5">
                <x-theme-toggle :compact="true" />

                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center gap-2 px-3.5 py-2 bg-white border border-zinc-200/90 hover:border-zinc-400 text-xs font-bold rounded-full text-zinc-800 focus:outline-none transition-all cursor-pointer">
                            <img src="{{ Auth::user()->avatar_url }}" alt="{{ Auth::user()->name }}" class="w-6 h-6 rounded-full object-cover border border-zinc-200">
                            <span>{{ Auth::user()->name }}</span>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-zinc-400"></i>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="Auth::user()->profile_url">
                            Mi Perfil Público
                        </x-dropdown-link>
                        <x-dropdown-link :href="route('profile.edit')">
                            Ajustes de Perfil
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    class="text-red-600 hover:bg-red-50 font-bold"
                                    onclick="event.preventDefault(); this.closest('form').submit();">
                                Cerrar Sesión
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-full bg-white border border-zinc-200 text-zinc-600 hover:text-zinc-950 focus:outline-none transition-colors">
                    <span x-show="!open" class="inline-flex">
                        <i data-lucide="menu" class="w-5 h-5"></i>
                    </span>
                    <span x-show="open" x-cloak class="inline-flex">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </span>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden bg-white border-t border-zinc-200/80 px-4 py-3 space-y-2">
        <div class="space-y-1">
            <x-responsive-nav-link :href="route('home')" :active="request()->routeIs('home') || request()->routeIs('dashboard')">
                Marketplace
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('library.index')" :active="request()->routeIs('library.*')">
                Mi Librería
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('wallet.index')" :active="request()->routeIs('wallet.*')">
                Créditos
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('creator.sales')" :active="request()->routeIs('creator.*')">
                Estudio Creador
            </x-responsive-nav-link>
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-3 border-t border-zinc-100">
            <div class="px-3 mb-2">
                <div class="font-bold text-sm text-zinc-950">{{ Auth::user()->name }}</div>
                <div class="text-xs text-zinc-400">{{ Auth::user()->email }}</div>
            </div>

            <div class="space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    Ajustes de Perfil
                </x-responsive-nav-link>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            class="text-red-600"
                            onclick="event.preventDefault(); this.closest('form').submit();">
                        Cerrar Sesión
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
