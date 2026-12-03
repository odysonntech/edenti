<x-guest-layout>
    <div class="mb-6">
        <h2 class="text-2xl font-black text-zinc-950 tracking-tight">{{ __('Crear Cuenta') }}</h2>
        <p class="text-xs text-zinc-500 mt-1">{{ __('Únete a edenti para comprar y vender recursos creativos.') }}</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <!-- Nombre -->
        <div>
            <x-input-label for="name" :value="__('Nombre Completo')" />
            <x-text-input id="name" class="block w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" :placeholder="__('Tu nombre o estudio')" />
            <x-input-error :messages="$errors->get('name')" class="mt-1" />
        </div>

        <!-- Correo Electrónico -->
        <div>
            <x-input-label for="email" :value="__('Correo Electrónico')" />
            <x-text-input id="email" class="block w-full" type="email" name="email" :value="old('email')" required autocomplete="username" :placeholder="__('ejemplo@correo.com')" />
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>

        <!-- Contraseña -->
        <div>
            <x-input-label for="password" :value="__('Contraseña')" />
            <x-text-input id="password" class="block w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password"
                            :placeholder="__('Mínimo 8 caracteres')" />
            <x-input-error :messages="$errors->get('password')" class="mt-1" />
        </div>

        <!-- Confirmar Contraseña -->
        <div>
            <x-input-label for="password_confirmation" :value="__('Confirmar Contraseña')" />
            <x-text-input id="password_confirmation" class="block w-full"
                            type="password"
                            name="password_confirmation" 
                            required autocomplete="new-password"
                            :placeholder="__('Repite tu contraseña')" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1" />
        </div>

        <div class="pt-2 flex flex-col sm:flex-row items-center justify-between gap-4">
            <a class="text-xs font-bold text-zinc-500 hover:text-zinc-950 transition-colors" href="{{ route('login') }}">
                {{ __('¿Ya tienes cuenta? Iniciar Sesión') }}
            </a>

            <x-primary-button class="w-full sm:w-auto">
                {{ __('Registrarse') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
