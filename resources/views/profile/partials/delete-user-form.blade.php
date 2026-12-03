<section class="space-y-5">
    <header class="border-b border-zinc-100 pb-4">
        <h2 class="text-xl font-black text-zinc-950 tracking-tight">
            Eliminar Cuenta
        </h2>

        <p class="mt-1 text-xs text-zinc-500 leading-relaxed">
            Una vez que elimines tu cuenta, todos tus recursos y datos asociados se borrarán de forma permanente. Antes de continuar, descarga cualquier archivo que desees conservar.
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >Eliminar Cuenta</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6 md:p-8 space-y-5">
            @csrf
            @method('delete')

            <div>
                <h2 class="text-xl font-black text-zinc-950 tracking-tight">
                    ¿Seguro que deseas eliminar tu cuenta?
                </h2>

                <p class="mt-1.5 text-xs text-zinc-500 leading-relaxed">
                    Esta acción es irreversible y eliminará todos tus recursos, historial y datos de forma permanente. Ingresa tu contraseña actual para confirmar.
                </p>
            </div>

            <div>
                <x-input-label for="password" value="Contraseña" class="sr-only" />

                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="block w-full"
                    placeholder="Ingresa tu contraseña actual"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <x-secondary-button x-on:click="$dispatch('close')">
                    Cancelar
                </x-secondary-button>

                <x-danger-button>
                    Eliminar Cuenta
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
