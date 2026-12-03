<x-guest-layout>
    <div class="mb-6">
        <h2 class="text-2xl font-black text-zinc-950 tracking-tight">Confirmar Contraseña</h2>
        <p class="text-xs text-zinc-500 mt-1">Por tu seguridad, confirma tu contraseña antes de continuar.</p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf

        <!-- Password -->
        <div>
            <x-input-label for="password" value="Contraseña" />
            <x-text-input id="password" class="block w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password"
                            placeholder="Tu contraseña" />
            <x-input-error :messages="$errors->get('password')" class="mt-1" />
        </div>

        <div class="pt-2 flex justify-end">
            <x-primary-button class="w-full">
                Confirmar
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
