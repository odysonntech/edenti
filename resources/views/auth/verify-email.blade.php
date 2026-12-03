<x-guest-layout>
    <div class="mb-6">
        <h2 class="text-2xl font-black text-zinc-950 tracking-tight">Verifica tu Correo</h2>
        <p class="text-xs text-zinc-500 mt-1.5 leading-relaxed">
            ¡Gracias por registrarte en edenti! Antes de comenzar, verifica tu dirección de correo electrónico haciendo clic en el enlace que te acabamos de enviar. Si no lo recibiste, podemos enviarte otro.
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-5 p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
            Se ha enviado un nuevo enlace de verificación a tu correo electrónico.
        </div>
    @endif

    <div class="pt-2 flex flex-col sm:flex-row items-center justify-between gap-4">
        <form method="POST" action="{{ route('verification.send') }}" class="w-full sm:w-auto">
            @csrf

            <x-primary-button class="w-full sm:w-auto">
                Reenviar Correo de Verificación
            </x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="text-xs font-bold text-zinc-500 hover:text-zinc-950 transition-colors cursor-pointer">
                Cerrar Sesión
            </button>
        </form>
    </div>
</x-guest-layout>
