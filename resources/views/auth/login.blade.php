<x-guest-layout>
    <div class="mb-6">
        <h2 class="text-2xl font-black text-zinc-950 tracking-tight">{{ __('Iniciar Sesión') }}</h2>
        <p class="text-xs text-zinc-500 mt-1">{{ __('Accede a tu billetera y biblioteca de recursos.') }}</p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Correo Electrónico')" />
            <x-text-input id="email" class="block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" :placeholder="__('ejemplo@correo.com')" />
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>

        <!-- Password -->
        <div>
            <div class="flex items-center justify-between mb-1">
                <x-input-label for="password" :value="__('Contraseña')" class="!mb-0" />
                @if (Route::has('password.request'))
                    <a class="text-[11px] font-bold text-zinc-500 hover:text-zinc-950 transition-colors" href="{{ route('password.request') }}">
                        {{ __('¿Olvidaste tu contraseña?') }}
                    </a>
                @endif
            </div>

            <x-text-input id="password" class="block w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password"
                            :placeholder="__('Tu contraseña')" />

            <x-input-error :messages="$errors->get('password')" class="mt-1" />
        </div>

        <!-- Remember Me -->
        <div class="block">
            <label for="remember_me" class="inline-flex items-center cursor-pointer">
                <input id="remember_me" type="checkbox" class="checkbox checkbox-sm checkbox-success rounded-lg border-zinc-300" name="remember">
                <span class="ms-2 text-xs font-semibold text-zinc-600">{{ __('Recordar mi sesión') }}</span>
            </label>
        </div>

        <div class="pt-2 flex flex-col sm:flex-row items-center justify-between gap-4">
            <a class="text-xs font-bold text-zinc-500 hover:text-zinc-950 transition-colors" href="{{ route('register') }}">
                {{ __('¿No tienes cuenta? Regístrate') }}
            </a>

            <x-primary-button class="w-full sm:w-auto">
                {{ __('Entrar') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
