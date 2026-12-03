@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <!-- Header y KPIs Rápidos -->
    <div class="bg-white rounded-3xl p-6 md:p-8 border border-zinc-200">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-3xl font-black text-zinc-950 tracking-tight flex items-center gap-2.5">
                    <i data-lucide="bug" class="w-7 h-7 text-rose-500"></i>
                    <span>Reportes de Errores e Incidencias</span>
                </h1>
                <p class="text-xs text-zinc-500 mt-1">Supervisa fallos técnicos, errores de interfaz, pagos y problemas reportados por los usuarios en la plataforma.</p>
            </div>
            <a href="{{ route('admin.index') }}" class="inline-flex items-center gap-2 px-4 py-2 text-xs font-bold text-zinc-700 bg-zinc-100 hover:bg-zinc-200 rounded-xl transition-all self-start md:self-auto border border-zinc-200">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                Volver al Panel
            </a>
        </div>

        <!-- Grid de Métricas de Incidencias -->
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mt-6 pt-6 border-t border-zinc-100">
            <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200">
                <p class="text-[10px] font-black text-zinc-400 uppercase tracking-wider">Total Reportes</p>
                <p class="text-2xl font-black text-zinc-950 mt-1">{{ number_format($stats['total']) }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200">
                <p class="text-[10px] font-black text-zinc-400 uppercase tracking-wider">Abiertos / Nuevos</p>
                <p class="text-2xl font-black text-rose-600 mt-1">{{ number_format($stats['open']) }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200">
                <p class="text-[10px] font-black text-zinc-400 uppercase tracking-wider">En Revisión</p>
                <p class="text-2xl font-black text-amber-600 mt-1">{{ number_format($stats['in_progress']) }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200">
                <p class="text-[10px] font-black text-zinc-400 uppercase tracking-wider">Resueltos</p>
                <p class="text-2xl font-black text-emerald-600 mt-1">{{ number_format($stats['resolved']) }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200 col-span-2 sm:col-span-1">
                <p class="text-[10px] font-black text-zinc-400 uppercase tracking-wider">Críticos Pendientes</p>
                <p class="text-2xl font-black {{ $stats['critical'] > 0 ? 'text-rose-600' : 'text-zinc-900' }} mt-1">{{ number_format($stats['critical']) }}</p>
            </div>
        </div>
    </div>

    <!-- Barra de Filtros y Búsqueda -->
    <div class="bg-white rounded-3xl p-6 border border-zinc-200">
        <form method="GET" action="{{ route('admin.bug-reports.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
            <div class="md:col-span-4 relative">
                <i data-lucide="search" class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 pointer-events-none"></i>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Buscar por título, descripción, URL o email..." class="w-full pl-10 pr-4 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all">
            </div>

            <div class="md:col-span-2">
                <select name="status" class="w-full px-3 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all">
                    <option value="">Todos los Estados</option>
                    <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Abiertos</option>
                    <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>En Revisión</option>
                    <option value="resolved" {{ request('status') === 'resolved' ? 'selected' : '' }}>Resueltos</option>
                    <option value="dismissed" {{ request('status') === 'dismissed' ? 'selected' : '' }}>Descartados</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <select name="severity" class="w-full px-3 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all">
                    <option value="">Toda Severidad</option>
                    <option value="critical" {{ request('severity') === 'critical' ? 'selected' : '' }}>Crítica</option>
                    <option value="high" {{ request('severity') === 'high' ? 'selected' : '' }}>Alta</option>
                    <option value="medium" {{ request('severity') === 'medium' ? 'selected' : '' }}>Media</option>
                    <option value="low" {{ request('severity') === 'low' ? 'selected' : '' }}>Baja</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <select name="category" class="w-full px-3 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all">
                    <option value="">Todas las Categorías</option>
                    <option value="ui" {{ request('category') === 'ui' ? 'selected' : '' }}>Interfaz / Diseño</option>
                    <option value="payment" {{ request('category') === 'payment' ? 'selected' : '' }}>Pagos / Saldo</option>
                    <option value="download" {{ request('category') === 'download' ? 'selected' : '' }}>Descargas</option>
                    <option value="auth" {{ request('category') === 'auth' ? 'selected' : '' }}>Sesión / Cuenta</option>
                    <option value="marketplace" {{ request('category') === 'marketplace' ? 'selected' : '' }}>Marketplace</option>
                    <option value="creator" {{ request('category') === 'creator' ? 'selected' : '' }}>Estudio Creador</option>
                    <option value="performance" {{ request('category') === 'performance' ? 'selected' : '' }}>Rendimiento</option>
                    <option value="other" {{ request('category') === 'other' ? 'selected' : '' }}>Otro</option>
                </select>
            </div>

            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 py-2.5 px-4 text-xs font-bold text-black bg-[#8be836] hover:bg-[#78cd2a] rounded-xl transition-all text-center">
                    Filtrar
                </button>
                @if(request()->anyFilled(['q', 'status', 'severity', 'category']))
                    <a href="{{ route('admin.bug-reports.index') }}" title="Limpiar filtros" class="py-2.5 px-3 text-xs font-bold text-zinc-500 bg-zinc-100 hover:bg-zinc-200 rounded-xl transition-all inline-flex items-center justify-center">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tabla de Reportes -->
    <div class="bg-white rounded-3xl border border-zinc-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table w-full text-left text-sm">
                <thead>
                    <tr class="bg-zinc-50 border-b border-zinc-200 text-zinc-400 text-xs uppercase font-extrabold tracking-wider">
                        <th class="py-4 px-6">ID / Fecha</th>
                        <th class="py-4 px-4">Severidad</th>
                        <th class="py-4 px-4">Problema & Ubicación</th>
                        <th class="py-4 px-4">Categoría</th>
                        <th class="py-4 px-4">Reportado Por</th>
                        <th class="py-4 px-4">Estado</th>
                        <th class="py-4 px-6 text-right">Acción</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse($reports as $r)
                        <tr class="hover:bg-zinc-50/70 transition-colors">
                            <td class="py-4 px-6">
                                <span class="font-mono text-xs font-bold text-zinc-950">#{{ $r->id }}</span>
                                <p class="text-[11px] text-zinc-400">{{ $r->created_at->format('d/m/Y H:i') }}</p>
                            </td>

                            <td class="py-4 px-4">
                                @php $sev = $r->getSeverityBadgeAttribute(); @endphp
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider {{ $sev['bg'] }} border">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $sev['dot'] }}"></span>
                                    {{ $sev['label'] }}
                                </span>
                            </td>

                            <td class="py-4 px-4 max-w-xs">
                                <a href="{{ route('admin.bug-reports.show', $r) }}" class="font-extrabold text-zinc-950 hover:underline block truncate" title="{{ $r->title }}">
                                    {{ $r->title }}
                                </a>
                                @if($r->page_url)
                                    <p class="text-[11px] text-zinc-400 truncate mt-0.5 flex items-center gap-1" title="{{ $r->page_url }}">
                                        <i data-lucide="map-pin" class="w-3 h-3 shrink-0"></i>
                                        <span class="truncate">{{ $r->page_url }}</span>
                                    </p>
                                @endif
                            </td>

                            <td class="py-4 px-4">
                                <span class="px-2.5 py-1 rounded-xl text-[10px] font-bold text-zinc-700 bg-zinc-100 border border-zinc-200 whitespace-nowrap">
                                    {{ $r->getCategoryLabelAttribute() }}
                                </span>
                            </td>

                            <td class="py-4 px-4">
                                @if($r->user)
                                    <a href="{{ route('admin.users.show', $r->user) }}" class="font-bold text-xs text-zinc-900 hover:underline block">
                                        {{ $r->user->name }}
                                    </a>
                                    <p class="text-[10px] text-zinc-400">{{ $r->user->email }}</p>
                                @else
                                    <span class="font-medium text-xs text-zinc-600 block">{{ $r->reporter_name ?? 'Anónimo' }}</span>
                                    @if($r->reporter_email)
                                        <p class="text-[10px] text-zinc-400">{{ $r->reporter_email }}</p>
                                    @endif
                                @endif
                            </td>

                            <td class="py-4 px-4">
                                @php $st = $r->getStatusBadgeAttribute(); @endphp
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider {{ $st['bg'] }} border whitespace-nowrap">
                                    {{ $st['label'] }}
                                </span>
                            </td>

                            <td class="py-4 px-6 text-right">
                                <a href="{{ route('admin.bug-reports.show', $r) }}" class="px-3 py-1.5 rounded-xl text-xs font-bold text-zinc-900 bg-zinc-100 hover:bg-zinc-200 border border-zinc-200 transition-all inline-flex items-center gap-1.5">
                                    <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                    Gestionar
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-zinc-400">
                                No hay reportes de errores que coincidan con los filtros seleccionados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($reports->hasPages())
            <div class="p-6 border-t border-zinc-100">
                {{ $reports->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
