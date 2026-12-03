<section>
    <header class="border-b border-zinc-100 pb-4">
        <h2 class="text-xl font-black text-zinc-950 tracking-tight">
            Información de Perfil
        </h2>

        <p class="mt-1 text-xs text-zinc-500">
            Actualiza la información pública de tu cuenta, nombre de usuario y correo electrónico.
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-5">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="name" value="Nombre Completo" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="username" value="Nombre de Usuario (@username)" />
            <x-text-input id="username" name="username" type="text" class="mt-1 block w-full" :value="old('username', $user->username)" placeholder="ej. dayana" />
            <x-input-error class="mt-2" :messages="$errors->get('username')" />
        </div>

        <div>
            <x-input-label for="bio" value="Biografía / Sobre ti" />
            <textarea id="bio" name="bio" rows="3" class="mt-1 block w-full bg-zinc-50/90 border border-zinc-300 rounded-2xl py-3 px-4 text-sm font-semibold text-zinc-900 focus:outline-none focus:ring-2 focus:ring-[#8be836] focus:border-transparent focus:bg-white transition-all placeholder:text-zinc-400" placeholder="Cuéntale a la comunidad qué tipo de recursos creas...">{{ old('bio', $user->bio) }}</textarea>
            <x-input-error class="mt-2" :messages="$errors->get('bio')" />
        </div>

        <div>
            <x-input-label for="email" value="Correo Electrónico" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-3 p-3.5 rounded-2xl bg-amber-50 border border-amber-200">
                    <p class="text-xs text-amber-900 font-semibold">
                        Tu dirección de correo electrónico no está verificada.

                        <button form="send-verification" class="underline font-black text-amber-950 hover:opacity-80 cursor-pointer ml-1">
                            Haz clic aquí para reenviar el correo de verificación.
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-bold text-xs text-emerald-700">
                            Se ha enviado un nuevo enlace de verificación a tu correo electrónico.
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center gap-4 pt-1">
            <x-primary-button>Guardar Cambios</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-xs font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-1.5 rounded-full"
                >Guardado correctamente.</p>
            @endif
        </div>
    </form>
</section>
