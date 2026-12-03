<x-guest-layout>
    <div class="mb-6">
        <h2 class="text-2xl font-black text-zinc-950 tracking-tight">Recuperar Contraseña</h2>
        <p class="text-xs text-zinc-500 mt-1">Ingresa tu correo y te enviaremos un enlace para restablecer tu contraseña.</p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" value="Correo Electrónico" />
            <x-text-input id="email" class="block w-full" type="email" name="email" :value="old('email')" required autofocus placeholder="ejemplo@correo.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>

        <div class="pt-2 flex flex-col sm:flex-row items-center justify-between gap-4">
            <a class="text-xs font-bold text-zinc-500 hover:text-zinc-950 transition-colors" href="{{ route('login') }}">
                ← Volver al inicio de sesión
            </a>

            <x-primary-button class="w-full sm:w-auto">
                Enviar Enlace
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
