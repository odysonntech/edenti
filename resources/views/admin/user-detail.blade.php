@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <!-- Navegación y Encabezado Principal -->
    <div class="bg-white rounded-3xl p-6 md:p-8 border border-zinc-200">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-zinc-100 pb-6">
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.users') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-zinc-600 bg-zinc-100 hover:bg-zinc-200 rounded-xl transition-all border border-zinc-200">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    Volver a Usuarios
                </a>
                <span class="text-xs text-zinc-400">/</span>
                <span class="text-xs font-bold text-zinc-500">Expediente de Usuario #{{ $user->id }}</span>
            </div>

            <!-- Acciones de Estado -->
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ $user->profile_url }}" target="_blank" class="px-3.5 py-2 text-xs font-bold text-zinc-700 bg-zinc-100 hover:bg-zinc-200 border border-zinc-200 rounded-xl transition-all flex items-center gap-1.5">
                    <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                    <span>Ver Perfil Público</span>
                </a>

                @if($user->isVerified())
                    <form action="{{ route('admin.users.revoke-verify', $user) }}" method="POST" onsubmit="return confirm('¿Retirar la insignia de verificación a este usuario?');">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 text-xs font-bold text-sky-800 bg-sky-50 hover:bg-sky-100 border border-sky-200 rounded-xl transition-all flex items-center gap-1.5 cursor-pointer" title="Cuenta verificada">
                            <x-verified-badge size="w-4 h-4" />
                            <span>Verificado (Retirar)</span>
                        </button>
                    </form>
                @else
                    <form action="{{ route('admin.users.grant-verify', $user) }}" method="POST" onsubmit="return confirm('¿Otorgar insignia oficial de verificación a este usuario?');">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 text-xs font-bold text-zinc-700 bg-white hover:bg-sky-50 hover:text-sky-700 border border-zinc-200 rounded-xl transition-all flex items-center gap-1.5 cursor-pointer">
                            <i data-lucide="badge-check" class="w-4 h-4 text-sky-500"></i>
                            <span>Verificar Cuenta</span>
                        </button>
                    </form>
                @endif

                @if($user->id !== auth()->id())
                    @if($user->isBlocked())
                        <form action="{{ route('admin.users.toggle-block', $user) }}" method="POST" onsubmit="return confirm('¿Desbloquear la cuenta de este usuario?');">
                            @csrf
                            <button type="submit" class="px-3.5 py-2 text-xs font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-xl transition-all flex items-center gap-1.5">
                                <i data-lucide="lock-open" class="w-4 h-4"></i>
                                Desbloquear Acceso
                            </button>
                        </form>
                    @else
                        <button type="button" onclick="document.getElementById('blockFormSection').scrollIntoView({behavior: 'smooth'})" class="px-3.5 py-2 text-xs font-bold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-xl transition-all flex items-center gap-1.5">
                            <i data-lucide="lock" class="w-4 h-4"></i>
                            Bloquear Usuario
                        </button>
                    @endif
                @endif
            </div>
        </div>

        <!-- Perfil Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 pt-6">
            <div class="flex items-center gap-5">
                @if($user->avatar)
                    <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-20 h-20 rounded-3xl object-cover border-2 border-zinc-200">
                @else
                    <div class="w-20 h-20 rounded-3xl bg-zinc-950 text-white flex items-center justify-center text-2xl font-black">
                        {{ strtoupper(substr($user->name, 0, 2)) }}
                    </div>
                @endif
                <div>
                    <div class="flex flex-wrap items-center gap-3">
                        <div class="flex items-center gap-2">
                            <h1 class="text-2xl font-black text-zinc-950">{{ $user->name }}</h1>
                            @if($user->isVerified())
                                <x-verified-badge size="w-5 h-5" />
                            @endif
                        </div>
                        @if($user->isAdmin())
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-purple-50 text-purple-700 border border-purple-200">
                                <i data-lucide="crown" class="w-3 h-3"></i>
                                <span>Administrador</span>
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-zinc-100 text-zinc-600 border border-zinc-200">
                                <i data-lucide="user" class="w-3 h-3"></i>
                                <span>Usuario</span>
                            </span>
                        @endif

                        @if($user->isBlocked())
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-rose-50 text-rose-700 border border-rose-200 flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>
                                Acceso Bloqueado
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                Cuenta Activa
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-zinc-500 mt-1">
                        @<span>{{ $user->username ?? 'sin_usuario' }}</span> • {{ $user->email }}
                    </p>
                    <p class="text-[11px] text-zinc-400 mt-0.5">
                        Miembro desde el {{ $user->created_at->format('d/m/Y H:i') }} (hace {{ $user->created_at->diffForHumans() }})
                    </p>
                </div>
            </div>
        </div>

        @if($user->isBlocked())
            <!-- Alerta de Bloqueo Activo -->
            <div class="mt-6 p-4 rounded-2xl bg-rose-50 border border-rose-200">
                <div class="flex items-start gap-3">
                    <div class="p-1.5 rounded-xl bg-rose-100 text-rose-700">
                        <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h4 class="text-xs font-black uppercase tracking-wider text-rose-900">Esta cuenta se encuentra bloqueada</h4>
                        <p class="text-xs text-rose-800 mt-0.5">
                            <strong>Motivo registrado:</strong> {{ $user->blocked_reason ?? 'Sin motivo específico.' }}
                        </p>
                        <p class="text-[11px] text-rose-600 mt-1">
                            Bloqueado el: {{ $user->blocked_at ? $user->blocked_at->format('d/m/Y H:i:s') : 'Fecha no registrada' }}
                        </p>
                    </div>
                </div>
            </div>
        @endif

        <!-- KPIs del Usuario -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 mt-6 pt-6 border-t border-zinc-100">
            <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200">
                <p class="text-[10px] font-black text-zinc-400 uppercase tracking-wider">Créditos (Saldo)</p>
                <p class="text-xl font-black text-zinc-950 mt-1">${{ number_format($wallet->balance, 2) }}</p>
                <p class="text-[10px] text-zinc-400 mt-0.5">Para compras</p>
            </div>

            <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200">
                <p class="text-[10px] font-black text-zinc-400 uppercase tracking-wider">Ganancias</p>
                <p class="text-xl font-black text-emerald-600 mt-1">${{ number_format($wallet->earnings_balance, 2) }}</p>
                <p class="text-[10px] text-zinc-400 mt-0.5">Por retirar o usar</p>
            </div>

            <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200">
                <p class="text-[10px] font-black text-zinc-400 uppercase tracking-wider">Total Gastado</p>
                <p class="text-xl font-black text-zinc-900 mt-1">${{ number_format($stats['total_spent'], 2) }}</p>
                <p class="text-[10px] text-zinc-400 mt-0.5">{{ $stats['purchases_count'] }} compras</p>
            </div>

            <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200">
                <p class="text-[10px] font-black text-zinc-400 uppercase tracking-wider">Total Vendido</p>
                <p class="text-xl font-black text-emerald-600 mt-1">${{ number_format($stats['total_earned'], 2) }}</p>
                <p class="text-[10px] text-zinc-400 mt-0.5">{{ $stats['sales_count'] }} ventas</p>
            </div>

            <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200">
                <p class="text-[10px] font-black text-zinc-400 uppercase tracking-wider">Librerías Creadas</p>
                <p class="text-xl font-black text-zinc-900 mt-1">{{ $stats['products_count'] }}</p>
                <p class="text-[10px] text-zinc-400 mt-0.5">{{ $stats['total_items_count'] }} ítems subidos</p>
            </div>

            {{-- KPI Reclamaciones (Deshabilitado temporalmente)
            <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200">
                <p class="text-[10px] font-black text-zinc-400 uppercase tracking-wider">Reclamaciones</p>
                <p class="text-xl font-black {{ $stats['claims_count'] > 0 ? 'text-amber-600' : 'text-zinc-900' }} mt-1">{{ $stats['claims_count'] }}</p>
                <p class="text-[10px] text-zinc-400 mt-0.5">Copyright / DMCA</p>
            </div>
            --}}
        </div>
    </div>

    <!-- Formulario de Modificación de Perfil y Ajustes Administrativos -->
    <div class="bg-white rounded-3xl p-6 md:p-8 border border-zinc-200">
        <div class="border-b border-zinc-100 pb-4 mb-6">
            <h2 class="text-xl font-black text-zinc-950">Modificar Datos de Usuario & Permisos</h2>
            <p class="text-xs text-zinc-500 mt-1">Actualiza información personal, credenciales, rol o ajusta manualmente sus saldos de billetera.</p>
        </div>

        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1.5">Nombre Completo *</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full px-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1.5">Nombre de Usuario (@username)</label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-xs font-bold">@</span>
                        <input type="text" name="username" value="{{ old('username', $user->username) }}" class="w-full pl-8 pr-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1.5">Correo Electrónico *</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full px-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1.5">Rol en la Plataforma *</label>
                    <select name="role" class="w-full px-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all" {{ $user->id === auth()->id() ? 'disabled' : '' }}>
                        <option value="user" {{ old('role', $user->role) === 'user' ? 'selected' : '' }}>Usuario Estándar</option>
                        <option value="admin" {{ old('role', $user->role) === 'admin' ? 'selected' : '' }}>Administrador</option>
                    </select>
                    @if($user->id === auth()->id())
                        <input type="hidden" name="role" value="admin">
                        <p class="text-[10px] text-zinc-400 mt-1">No puedes cambiar tu propio rol desde tu sesión.</p>
                    @endif
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1.5">Biografía o Descripción</label>
                    <textarea name="bio" rows="2" class="w-full px-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all" placeholder="Información pública del perfil...">{{ old('bio', $user->bio) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1.5">Nueva Contraseña (Opcional)</label>
                    <input type="password" name="password" placeholder="Dejar en blanco para mantener la actual" class="w-full px-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all">
                    <p class="text-[10px] text-zinc-400 mt-1">Mínimo 8 caracteres si se especifica.</p>
                </div>
            </div>

            <!-- Ajuste Administrativo de Billetera -->
            <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200">
                <h3 class="text-xs font-black uppercase tracking-wider text-zinc-900 mb-2">Ajuste Directo de Saldos (Auditable)</h3>
                <p class="text-[11px] text-zinc-500 mb-4">Cualquier cambio a los saldos creará un registro de transacción de tipo <code class="font-bold text-zinc-800">admin_adjustment</code> con tu usuario como auditor.</p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-bold text-zinc-600 mb-1">Saldo de Créditos (Para compras) ($)</label>
                        <input type="number" step="0.01" min="0" name="balance" value="{{ old('balance', $wallet->balance) }}" class="w-full px-3.5 py-2 text-xs font-bold bg-white border border-zinc-200 rounded-xl focus:border-zinc-950 outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-zinc-600 mb-1">Saldo de Ganancias (Creador) ($)</label>
                        <input type="number" step="0.01" min="0" name="earnings_balance" value="{{ old('earnings_balance', $wallet->earnings_balance) }}" class="w-full px-3.5 py-2 text-xs font-bold bg-white border border-zinc-200 rounded-xl focus:border-zinc-950 outline-none transition-all">
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <button type="submit" class="px-6 py-2.5 text-xs font-bold text-black bg-[#8be836] hover:bg-[#78cd2a] rounded-xl transition-all">
                    Guardar Cambios del Perfil
                </button>
            </div>
        </form>
    </div>

    <!-- Módulo de Suspensión / Bloqueo -->
    @if($user->id !== auth()->id())
        <div id="blockFormSection" class="bg-white rounded-3xl p-6 md:p-8 border border-zinc-200">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h3 class="text-lg font-black text-zinc-950">
                        {{ $user->isBlocked() ? 'Desbloquear Acceso del Usuario' : 'Bloquear / Suspender Acceso' }}
                    </h3>
                    <p class="text-xs text-zinc-500 mt-1">
                        {{ $user->isBlocked() 
                            ? 'Este usuario actualmente no puede ingresar a la plataforma. Puedes restaurar su acceso en cualquier momento.' 
                            : 'Suspender a este usuario cerrará sus sesiones activas e impedirá cualquier intento de inicio de sesión.' }}
                    </p>
                </div>

                @if($user->isBlocked())
                    <form action="{{ route('admin.users.toggle-block', $user) }}" method="POST">
                        @csrf
                        <button type="submit" class="px-5 py-2.5 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl transition-all">
                            Restaurar y Desbloquear Acceso
                        </button>
                    </form>
                @endif
            </div>

            @if(!$user->isBlocked())
                <form action="{{ route('admin.users.toggle-block', $user) }}" method="POST" class="mt-4 pt-4 border-t border-zinc-100 space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1">
                            Motivo o Justificación del Bloqueo
                        </label>
                        <input type="text" name="blocked_reason" required placeholder="Ej: Reportes por infracción de copyright, conducta indebida, etc." class="w-full px-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all">
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" onclick="return confirm('¿Seguro que deseas bloquear a este usuario?');" class="px-5 py-2.5 text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-xl transition-all">
                            Confirmar Bloqueo de Acceso
                        </button>
                    </div>
                </form>
            @endif
        </div>
    @endif

    <!-- Todo sobre el Usuario: Pestañas de Auditoría -->
    <div class="bg-white rounded-3xl border border-zinc-200 overflow-hidden" x-data="{ activeTab: 'products' }">
        <!-- Navegación de Pestañas con Swiper -->
        <div class="px-6 pt-6 border-b border-zinc-200 bg-zinc-50/50">
            <x-pill-swiper>
                <div class="swiper-slide">
                    <button @click="activeTab = 'products'" :class="activeTab === 'products' ? 'border-zinc-950 text-zinc-950 bg-white' : 'border-transparent text-zinc-500 hover:text-zinc-800'" class="px-4 py-3 text-xs font-bold border-b-2 rounded-t-xl transition-all whitespace-nowrap flex items-center gap-1.5 cursor-pointer">
                        <i data-lucide="package" class="w-3.5 h-3.5"></i>
                        <span>Librerías Creadas ({{ $products->count() }})</span>
                    </button>
                </div>
                <div class="swiper-slide">
                    <button @click="activeTab = 'purchases'" :class="activeTab === 'purchases' ? 'border-zinc-950 text-zinc-950 bg-white' : 'border-transparent text-zinc-500 hover:text-zinc-800'" class="px-4 py-3 text-xs font-bold border-b-2 rounded-t-xl transition-all whitespace-nowrap flex items-center gap-1.5 cursor-pointer">
                        <i data-lucide="shopping-bag" class="w-3.5 h-3.5"></i>
                        <span>Compras Realizadas ({{ $stats['purchases_count'] }})</span>
                    </button>
                </div>
                <div class="swiper-slide">
                    <button @click="activeTab = 'sales'" :class="activeTab === 'sales' ? 'border-zinc-950 text-zinc-950 bg-white' : 'border-transparent text-zinc-500 hover:text-zinc-800'" class="px-4 py-3 text-xs font-bold border-b-2 rounded-t-xl transition-all whitespace-nowrap flex items-center gap-1.5 cursor-pointer">
                        <i data-lucide="dollar-sign" class="w-3.5 h-3.5"></i>
                        <span>Ventas Recibidas ({{ $stats['sales_count'] }})</span>
                    </button>
                </div>
                <div class="swiper-slide">
                    <button @click="activeTab = 'transactions'" :class="activeTab === 'transactions' ? 'border-zinc-950 text-zinc-950 bg-white' : 'border-transparent text-zinc-500 hover:text-zinc-800'" class="px-4 py-3 text-xs font-bold border-b-2 rounded-t-xl transition-all whitespace-nowrap flex items-center gap-1.5 cursor-pointer">
                        <i data-lucide="credit-card" class="w-3.5 h-3.5"></i>
                        <span>Movimientos de Billetera ({{ $transactions->count() }})</span>
                    </button>
                </div>
            </x-pill-swiper>
        </div>

        <div class="p-6">
            <!-- Pestaña 1: Librerías Creadas -->
            <div x-show="activeTab === 'products'" class="space-y-4">
                @if($products->isEmpty())
                    <p class="text-xs text-zinc-400 py-6 text-center">Este usuario no ha publicado librerías en la plataforma.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="table w-full text-xs">
                            <thead>
                                <tr class="border-b border-zinc-200 text-zinc-400 uppercase font-bold text-[10px]">
                                    <th class="py-3 px-4">Librería</th>
                                    <th class="py-3 px-4">Categoría</th>
                                    <th class="py-3 px-4">Precio Pack</th>
                                    <th class="py-3 px-4">Ítems</th>
                                    <th class="py-3 px-4">Estado</th>
                                    <th class="py-3 px-4">Fecha</th>
                                    <th class="py-3 px-4 text-right">Acción</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-100">
                                @foreach($products as $product)
                                    <tr class="hover:bg-zinc-50">
                                        <td class="py-3 px-4 font-bold text-zinc-950">
                                            {{ $product->title }}
                                        </td>
                                        <td class="py-3 px-4 text-zinc-500">
                                            {{ $product->category->name ?? 'General' }}
                                        </td>
                                        <td class="py-3 px-4 font-bold text-zinc-900">
                                            ${{ number_format($product->price, 2) }}
                                        </td>
                                        <td class="py-3 px-4 text-zinc-600">
                                            {{ $product->items_count }} ítems
                                        </td>
                                        <td class="py-3 px-4">
                                            @if($product->status === 'published')
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Publicado</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-zinc-100 text-zinc-600 border border-zinc-200">Archivado</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4 text-zinc-400">
                                            {{ $product->created_at->format('d/m/Y') }}
                                        </td>
                                        <td class="py-3 px-4 text-right">
                                            <a href="{{ route('admin.libraries.show', $product) }}" class="px-2.5 py-1 text-[11px] font-bold text-zinc-700 bg-zinc-100 hover:bg-zinc-200 rounded-lg border border-zinc-200">
                                                Ver Recurso
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- Pestaña 2: Compras Realizadas -->
            <div x-show="activeTab === 'purchases'" class="space-y-4">
                @if($purchases->isEmpty())
                    <p class="text-xs text-zinc-400 py-6 text-center">Este usuario no ha realizado compras aún.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="table w-full text-xs">
                            <thead>
                                <tr class="border-b border-zinc-200 text-zinc-400 uppercase font-bold text-[10px]">
                                    <th class="py-3 px-4">Fecha</th>
                                    <th class="py-3 px-4">Concepto / Ítem</th>
                                    <th class="py-3 px-4">Vendedor</th>
                                    <th class="py-3 px-4">Precio Pagado</th>
                                    <th class="py-3 px-4">Comisión Plataforma</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-100">
                                @foreach($purchases as $p)
                                    <tr class="hover:bg-zinc-50">
                                        <td class="py-3 px-4 text-zinc-400">
                                            {{ $p->created_at->format('d/m/Y H:i') }}
                                        </td>
                                        <td class="py-3 px-4 font-bold text-zinc-900">
                                            @if($p->productItem)
                                                <span class="inline-flex items-center gap-1.5">
                                                    <i data-lucide="file" class="w-3.5 h-3.5 text-zinc-400 shrink-0"></i>
                                                    <span>Ítem: {{ $p->productItem->title }} (De: {{ $p->product->title ?? 'Librería' }})</span>
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5">
                                                    <i data-lucide="package" class="w-3.5 h-3.5 text-zinc-400 shrink-0"></i>
                                                    <span>Librería Completa: {{ $p->product->title ?? 'Recurso' }}</span>
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4 text-zinc-600">
                                            {{ $p->seller->name ?? 'Usuario Desconocido' }}
                                        </td>
                                        <td class="py-3 px-4 font-black text-zinc-950">
                                            ${{ number_format($p->price_paid, 2) }}
                                        </td>
                                        <td class="py-3 px-4 text-zinc-500">
                                            ${{ number_format($p->platform_fee, 2) }} (10%)
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($purchases->hasPages())
                        <div class="pt-4">
                            {{ $purchases->links() }}
                        </div>
                    @endif
                @endif
            </div>

            <!-- Pestaña 3: Ventas Recibidas -->
            <div x-show="activeTab === 'sales'" class="space-y-4">
                @if($sales->isEmpty())
                    <p class="text-xs text-zinc-400 py-6 text-center">Este usuario no tiene ventas registradas.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="table w-full text-xs">
                            <thead>
                                <tr class="border-b border-zinc-200 text-zinc-400 uppercase font-bold text-[10px]">
                                    <th class="py-3 px-4">Fecha</th>
                                    <th class="py-3 px-4">Recurso Vendido</th>
                                    <th class="py-3 px-4">Comprador</th>
                                    <th class="py-3 px-4">Total Bruto</th>
                                    <th class="py-3 px-4">Ganancia Neta (90%)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-100">
                                @foreach($sales as $s)
                                    <tr class="hover:bg-zinc-50">
                                        <td class="py-3 px-4 text-zinc-400">
                                            {{ $s->created_at->format('d/m/Y H:i') }}
                                        </td>
                                        <td class="py-3 px-4 font-bold text-zinc-900">
                                            @if($s->productItem)
                                                <span class="inline-flex items-center gap-1.5">
                                                    <i data-lucide="file" class="w-3.5 h-3.5 text-zinc-400 shrink-0"></i>
                                                    <span>Ítem: {{ $s->productItem->title }}</span>
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5">
                                                    <i data-lucide="package" class="w-3.5 h-3.5 text-zinc-400 shrink-0"></i>
                                                    <span>Pack: {{ $s->product->title ?? 'Librería' }}</span>
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4 text-zinc-600">
                                            {{ $s->buyer->name ?? 'Cliente Desconocido' }}
                                        </td>
                                        <td class="py-3 px-4 text-zinc-900">
                                            ${{ number_format($s->price_paid, 2) }}
                                        </td>
                                        <td class="py-3 px-4 font-black text-emerald-600">
                                            +${{ number_format($s->seller_earnings, 2) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($sales->hasPages())
                        <div class="pt-4">
                            {{ $sales->links() }}
                        </div>
                    @endif
                @endif
            </div>

            <!-- Pestaña 4: Movimientos de Billetera -->
            <div x-show="activeTab === 'transactions'" class="space-y-4">
                @if($transactions->isEmpty())
                    <p class="text-xs text-zinc-400 py-6 text-center">Sin transacciones registradas para este usuario.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="table w-full text-xs">
                            <thead>
                                <tr class="border-b border-zinc-200 text-zinc-400 uppercase font-bold text-[10px]">
                                    <th class="py-3 px-4">Fecha</th>
                                    <th class="py-3 px-4">Tipo</th>
                                    <th class="py-3 px-4">Descripción</th>
                                    <th class="py-3 px-4">Monto</th>
                                    <th class="py-3 px-4">Saldo Posterior</th>
                                    <th class="py-3 px-4">Referencia</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-100">
                                @foreach($transactions as $t)
                                    <tr class="hover:bg-zinc-50">
                                        <td class="py-3 px-4 text-zinc-400">
                                            {{ $t->created_at->format('d/m/Y H:i') }}
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-zinc-100 text-zinc-700 border border-zinc-200">
                                                {{ $t->type }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-zinc-700 font-medium">
                                            {{ $t->description ?? 'Sin descripción' }}
                                        </td>
                                        <td class="py-3 px-4 font-bold {{ $t->amount >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                            {{ $t->amount >= 0 ? '+' : '' }}${{ number_format($t->amount, 2) }}
                                        </td>
                                        <td class="py-3 px-4 text-zinc-600 font-bold">
                                            ${{ number_format($t->balance_after, 2) }}
                                        </td>
                                        <td class="py-3 px-4 text-zinc-400 font-mono text-[10px]">
                                            {{ $t->reference_id ?? '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Pestaña 5: Reclamaciones DMCA / Copyright (Deshabilitado temporalmente)
            <div x-show="activeTab === 'claims'" class="space-y-4">
                @if($claims->isEmpty())
                    <p class="text-xs text-zinc-400 py-6 text-center">No hay disputas o reclamaciones de derechos de autor vinculadas a este usuario.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="table w-full text-xs">
                            <thead>
                                <tr class="border-b border-zinc-200 text-zinc-400 uppercase font-bold text-[10px]">
                                    <th class="py-3 px-4">ID</th>
                                    <th class="py-3 px-4">Rol del Usuario</th>
                                    <th class="py-3 px-4">Recurso Afectado</th>
                                    <th class="py-3 px-4">Estado</th>
                                    <th class="py-3 px-4">Fecha</th>
                                    <th class="py-3 px-4 text-right">Acción</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-100">
                                @foreach($claims as $c)
                                    <tr class="hover:bg-zinc-50">
                                        <td class="py-3 px-4 font-bold text-zinc-950">
                                            #{{ $c->id }}
                                        </td>
                                        <td class="py-3 px-4">
                                            @if($c->user_id === $user->id)
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">Reclamante</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Creador Denunciado</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4 font-medium text-zinc-900">
                                            {{ $c->product->title ?? 'Librería' }}
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider
                                                {{ $c->status === 'resolved' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : '' }}
                                                {{ $c->status === 'pending' ? 'bg-amber-50 text-amber-700 border border-amber-200' : '' }}
                                                {{ $c->status === 'rejected' ? 'bg-zinc-100 text-zinc-600 border border-zinc-200' : '' }}
                                                {{ $c->status === 'appealed' ? 'bg-purple-50 text-purple-700 border border-purple-200' : '' }}">
                                                {{ $c->status }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-zinc-400">
                                            {{ $c->created_at->format('d/m/Y') }}
                                        </td>
                                        <td class="py-3 px-4 text-right">
                                            <a href="{{ route('admin.copyright.show', $c) }}" class="px-2.5 py-1 text-[11px] font-bold text-zinc-700 bg-zinc-100 hover:bg-zinc-200 rounded-lg border border-zinc-200">
                                                Auditar Caso
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
            --}}
        </div>
    </div>
</div>
@endsection
