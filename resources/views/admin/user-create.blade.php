@extends('layouts.admin')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Encabezado -->
    <div class="bg-white rounded-3xl p-6 md:p-8 border border-zinc-200">
        <div class="flex items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-2">
                    <a href="{{ route('admin.users') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-zinc-600 bg-zinc-100 hover:bg-zinc-200 rounded-xl transition-all border border-zinc-200">
                        <i data-lucide="arrow-left" class="w-4 h-4"></i>
                        Volver a Usuarios
                    </a>
                    <span class="text-xs text-zinc-400">/</span>
                    <span class="text-xs font-bold text-zinc-500">Nuevo Registro</span>
                </div>
                <h1 class="text-3xl font-black text-zinc-950 tracking-tight">Crear Nuevo Usuario</h1>
                <p class="text-xs text-zinc-500 mt-1">Registra una nueva cuenta manualmente, asigna su rol inicial y configura sus saldos si es necesario.</p>
            </div>
        </div>
    </div>

    <!-- Formulario de Creación -->
    <div class="bg-white rounded-3xl p-6 md:p-8 border border-zinc-200">
        <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-6">
            @csrf

            <!-- Información Personal y Cuenta -->
            <div>
                <h2 class="text-sm font-black uppercase tracking-wider text-zinc-900 border-b border-zinc-100 pb-3 mb-4">
                    1. Información Básica & Acceso
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1.5">
                            Nombre Completo *
                        </label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="Ej: Dayana Silva" class="w-full px-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all">
                        @error('name')
                            <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1.5">
                            Nombre de Usuario (@username)
                        </label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-xs font-bold">@</span>
                            <input type="text" name="username" value="{{ old('username') }}" placeholder="dayanasilva (opcional, se autogenera si vacío)" class="w-full pl-8 pr-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all">
                        </div>
                        @error('username')
                            <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1.5">
                            Correo Electrónico *
                        </label>
                        <input type="email" name="email" value="{{ old('email') }}" required placeholder="dayana@ejemplo.com" class="w-full px-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all">
                        @error('email')
                            <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1.5">
                            Rol Inicial *
                        </label>
                        <select name="role" required class="w-full px-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all">
                            <option value="user" {{ old('role', 'user') === 'user' ? 'selected' : '' }}>Usuario Estándar (Comprador / Creador)</option>
                            <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Administrador (Acceso total al panel)</option>
                        </select>
                        @error('role')
                            <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1.5">
                            Contraseña Inicial *
                        </label>
                        <input type="password" name="password" required placeholder="Mínimo 8 caracteres" class="w-full px-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all">
                        @error('password')
                            <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1.5">
                            Confirmar Contraseña *
                        </label>
                        <input type="password" name="password_confirmation" required placeholder="Repite la contraseña" class="w-full px-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1.5">
                            Biografía o Descripción Pública (Opcional)
                        </label>
                        <textarea name="bio" rows="2" placeholder="Presentación breve o perfil del usuario..." class="w-full px-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all">{{ old('bio') }}</textarea>
                    </div>

                    <div class="md:col-span-2">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="email_verified" value="1" {{ old('email_verified', true) ? 'checked' : '' }} class="rounded border-zinc-300 text-zinc-950 focus:ring-0">
                            <span class="text-xs font-bold text-zinc-700">Marcar correo electrónico como verificado inmediatamente</span>
                        </label>
                        <p class="text-[11px] text-zinc-400 ml-6">Permite al usuario utilizar todas las funciones sin requerir verificación por email previa.</p>
                    </div>
                </div>
            </div>

            <!-- Billetera y Saldos Iniciales -->
            <div class="p-5 rounded-2xl bg-zinc-50 border border-zinc-200 space-y-4">
                <div>
                    <h3 class="text-xs font-black uppercase tracking-wider text-zinc-900">
                        2. Billetera & Asignación de Saldos Iniciales (Opcional)
                    </h3>
                    <p class="text-[11px] text-zinc-500 mt-0.5">
                        Puedes asignar saldo de prueba o inicial directamente. Si se asigna, se registrará una transacción de auditoría administrativa.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-bold text-zinc-700 mb-1">
                            Créditos de Compra Iniciales ($)
                        </label>
                        <input type="number" step="0.01" min="0" name="initial_balance" value="{{ old('initial_balance', '0.00') }}" class="w-full px-3.5 py-2 text-xs font-bold bg-white border border-zinc-200 rounded-xl focus:border-zinc-950 outline-none transition-all">
                        <p class="text-[10px] text-zinc-400 mt-0.5">Saldo en wallet para comprar recursos y librerías.</p>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-zinc-700 mb-1">
                            Saldo de Ganancias Inicial ($)
                        </label>
                        <input type="number" step="0.01" min="0" name="initial_earnings_balance" value="{{ old('initial_earnings_balance', '0.00') }}" class="w-full px-3.5 py-2 text-xs font-bold bg-white border border-zinc-200 rounded-xl focus:border-zinc-950 outline-none transition-all">
                        <p class="text-[10px] text-zinc-400 mt-0.5">Saldo acumulado como creador (retirable o canjeable a créditos).</p>
                    </div>
                </div>
            </div>

            <!-- Acciones -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-zinc-100">
                <a href="{{ route('admin.users') }}" class="px-5 py-2.5 text-xs font-bold text-zinc-600 hover:bg-zinc-100 rounded-xl transition-all">
                    Cancelar
                </a>
                <button type="submit" class="px-6 py-2.5 text-xs font-bold text-black bg-[#8be836] hover:bg-[#78cd2a] rounded-xl transition-all flex items-center gap-1.5">
                    <i data-lucide="user-plus" class="w-4 h-4"></i>
                    Registrar Usuario
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
