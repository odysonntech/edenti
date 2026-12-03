@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <!-- Header y Métricas Rápidas -->
    <div class="bg-white rounded-3xl p-6 md:p-8 border border-zinc-200">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-3xl font-black text-zinc-950 tracking-tight">Gestión de Usuarios y Roles</h1>
                <p class="text-sm text-zinc-500 mt-1">Supervisa cuentas, audita actividades, gestiona permisos, modifica perfiles y bloquea accesos.</p>
            </div>
            <div class="flex items-center gap-2 self-start md:self-auto">
                <a href="{{ route('admin.users.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-black bg-[#8be836] hover:bg-[#78cd2a] rounded-xl transition-all border border-lime-500/30">
                    <i data-lucide="user-plus" class="w-4 h-4"></i>
                    <span>Nuevo Usuario</span>
                </a>
                <a href="{{ route('admin.index') }}" class="inline-flex items-center gap-2 px-4 py-2 text-xs font-bold text-zinc-700 bg-zinc-100 hover:bg-zinc-200 rounded-xl transition-all border border-zinc-200">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    Volver al Panel
                </a>
            </div>
        </div>

        <!-- Mini Stats Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mt-6 pt-6 border-t border-zinc-100">
            <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200">
                <p class="text-xs font-bold text-zinc-400 uppercase tracking-wider">Total Usuarios</p>
                <p class="text-2xl font-black text-zinc-950 mt-1">{{ number_format($stats['total_users']) }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200">
                <p class="text-xs font-bold text-zinc-400 uppercase tracking-wider">Activos</p>
                <p class="text-2xl font-black text-emerald-600 mt-1">{{ number_format($stats['active_count']) }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200">
                <p class="text-xs font-bold text-zinc-400 uppercase tracking-wider">Bloqueados</p>
                <p class="text-2xl font-black text-rose-600 mt-1">{{ number_format($stats['blocked_count']) }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200">
                <p class="text-xs font-bold text-zinc-400 uppercase tracking-wider">Administradores</p>
                <p class="text-2xl font-black text-purple-600 mt-1">{{ number_format($stats['admins_count']) }}</p>
            </div>
        </div>
    </div>

    <!-- Barra de Búsqueda y Filtros -->
    <div class="bg-white rounded-3xl p-6 border border-zinc-200">
        <form method="GET" action="{{ route('admin.users') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
            <div class="md:col-span-5 relative">
                <i data-lucide="search" class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 pointer-events-none"></i>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Buscar por nombre, @usuario o email..." class="w-full pl-10 pr-4 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all">
            </div>

            <div class="md:col-span-3">
                <select name="role" class="w-full px-3 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all">
                    <option value="">Todos los Roles</option>
                    <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Solo Administradores</option>
                    <option value="user" {{ request('role') === 'user' ? 'selected' : '' }}>Solo Usuarios estándar</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <select name="status" class="w-full px-3 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all">
                    <option value="">Todos los Estados</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Activos</option>
                    <option value="blocked" {{ request('status') === 'blocked' ? 'selected' : '' }}>Bloqueados</option>
                </select>
            </div>

            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 py-2.5 px-4 text-xs font-bold text-black bg-[#8be836] hover:bg-[#78cd2a] rounded-xl transition-all text-center">
                    Filtrar
                </button>
                @if(request()->anyFilled(['q', 'role', 'status']))
                    <a href="{{ route('admin.users') }}" title="Limpiar filtros" class="py-2.5 px-3 text-xs font-bold text-zinc-500 bg-zinc-100 hover:bg-zinc-200 rounded-xl transition-all inline-flex items-center justify-center">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tabla de Usuarios -->
    <div class="bg-white rounded-3xl border border-zinc-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table w-full text-left text-sm">
                <thead>
                    <tr class="bg-zinc-50 border-b border-zinc-200 text-zinc-400 text-xs uppercase font-extrabold tracking-wider">
                        <th class="py-4 px-6">Usuario</th>
                        <th class="py-4 px-4">Email</th>
                        <th class="py-4 px-4">Rol</th>
                        <th class="py-4 px-4">Créditos</th>
                        <th class="py-4 px-4">Ganancias</th>
                        <th class="py-4 px-4">Estado</th>
                        <th class="py-4 px-4">Registro</th>
                        <th class="py-4 px-6 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse($users as $user)
                        <tr class="hover:bg-zinc-50/70 transition-colors">
                            <td class="py-4 px-6">
                                <div class="flex items-center gap-3">
                                    @if($user->avatar)
                                        <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-10 h-10 rounded-full object-cover border border-zinc-200">
                                    @else
                                        <div class="w-10 h-10 rounded-full bg-zinc-900 text-white flex items-center justify-center text-xs font-black">
                                            {{ strtoupper(substr($user->name, 0, 2)) }}
                                        </div>
                                    @endif
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('admin.users.show', $user) }}" class="font-extrabold text-zinc-950 hover:underline">
                                                {{ $user->name }}
                                            </a>
                                            @if($user->id === auth()->id())
                                                <span class="px-1.5 py-0.5 text-[9px] font-black uppercase rounded bg-zinc-100 text-zinc-600 border border-zinc-200">Tú</span>
                                            @endif
                                        </div>
                                        <p class="text-xs text-zinc-400">@<span>{{ $user->username ?? 'sin_usuario' }}</span></p>
                                    </div>
                                </div>
                            </td>

                            <td class="py-4 px-4 text-xs font-medium text-zinc-600">
                                {{ $user->email }}
                            </td>

                            <td class="py-4 px-4">
                                @if($user->isAdmin())
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wide bg-purple-50 text-purple-700 border border-purple-200">
                                        <i data-lucide="crown" class="w-3 h-3"></i>
                                        <span>ADMIN</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wide bg-zinc-100 text-zinc-600 border border-zinc-200">
                                        USUARIO
                                    </span>
                                @endif
                            </td>

                            <td class="py-4 px-4 text-xs font-bold text-zinc-900">
                                ${{ number_format($user->getWallet()->balance, 2) }}
                            </td>

                            <td class="py-4 px-4 text-xs font-bold text-emerald-600">
                                ${{ number_format($user->getWallet()->earnings_balance, 2) }}
                            </td>

                            <td class="py-4 px-4">
                                @if($user->isBlocked())
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wide bg-rose-50 text-rose-700 border border-rose-200" title="{{ $user->blocked_reason ?? 'Sin motivo especificado' }}">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>
                                        BLOQUEADO
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wide bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                        ACTIVO
                                    </span>
                                @endif
                            </td>

                            <td class="py-4 px-4 text-xs text-zinc-400">
                                {{ $user->created_at->format('d/m/Y') }}
                            </td>

                            <td class="py-4 px-6 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <!-- Ver Perfil & Gestionar -->
                                    <a href="{{ route('admin.users.show', $user) }}" class="px-3 py-1.5 rounded-xl text-xs font-bold text-zinc-900 bg-zinc-100 hover:bg-zinc-200 border border-zinc-200 transition-all inline-flex items-center gap-1" title="Ver perfil completo">
                                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                        Gestionar
                                    </a>

                                    @if($user->id !== auth()->id())
                                        <!-- Bloquear / Desbloquear -->
                                        @if($user->isBlocked())
                                            <form action="{{ route('admin.users.toggle-block', $user) }}" method="POST" class="inline" onsubmit="return confirm('¿Desbloquear a este usuario? Podrá volver a iniciar sesión.');">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 rounded-xl text-xs font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 transition-all">
                                                    Desbloquear
                                                </button>
                                            </form>
                                        @else
                                            <button type="button" data-user-id="{{ $user->id }}" data-user-name="{{ $user->name }}" onclick="openBlockModal(this.dataset.userId, this.dataset.userName)" class="px-3 py-1.5 rounded-xl text-xs font-bold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 transition-all">
                                                Bloquear
                                            </button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-zinc-400">
                                No se encontraron usuarios con los criterios de búsqueda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="p-6 border-t border-zinc-100">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Modal para Bloqueo con Motivo -->
<div id="blockModal" class="fixed inset-0 bg-black/40 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl p-6 md:p-8 max-w-md w-full border border-zinc-200">
        <h3 class="text-xl font-black text-zinc-950">Bloquear Acceso de Usuario</h3>
        <p class="text-xs text-zinc-500 mt-1" id="blockModalDescription">
            Esta acción impedirá inmediatamente que el usuario inicie sesión en la plataforma y suspenderá su sesión activa.
        </p>

        <form id="blockModalForm" method="POST" action="" class="mt-4 space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-zinc-600 mb-1.5">
                    Motivo del Bloqueo (Visible para el usuario al intentar entrar)
                </label>
                <textarea name="blocked_reason" rows="3" required placeholder="Ej: Violación de términos de servicio, actividad sospechosa, etc." class="w-full px-3 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeBlockModal()" class="px-4 py-2 text-xs font-bold text-zinc-600 hover:bg-zinc-100 rounded-xl transition-all">
                    Cancelar
                </button>
                <button type="submit" class="px-4 py-2 text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-xl transition-all">
                    Confirmar Bloqueo
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openBlockModal(userId, userName) {
    const modal = document.getElementById('blockModal');
    const form = document.getElementById('blockModalForm');
    const desc = document.getElementById('blockModalDescription');
    form.action = `/admin/users/${userId}/block`;
    desc.textContent = `Estás a punto de suspender el acceso de ${userName}. El usuario no podrá iniciar sesión.`;
    modal.classList.remove('hidden');
}

function closeBlockModal() {
    document.getElementById('blockModal').classList.add('hidden');
}
</script>
@endsection
