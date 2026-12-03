@extends('layouts.admin')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <!-- Header y Navegación -->
    <div class="bg-white rounded-3xl p-6 md:p-8 border border-zinc-200">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-zinc-100 pb-5 mb-5">
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.bug-reports.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-zinc-600 bg-zinc-100 hover:bg-zinc-200 rounded-xl transition-all border border-zinc-200">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    Volver a Reportes
                </a>
                <span class="text-xs text-zinc-400">/</span>
                <span class="text-xs font-bold text-zinc-500">Incidencia #{{ $report->id }}</span>
            </div>

            <div class="flex items-center gap-2">
                @php 
                    $sev = $report->getSeverityBadgeAttribute(); 
                    $st = $report->getStatusBadgeAttribute();
                @endphp
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider {{ $sev['bg'] }} border">
                    <span class="w-2 h-2 rounded-full {{ $sev['dot'] }}"></span>
                    Severidad: {{ $sev['label'] }}
                </span>
                <span class="px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider {{ $st['bg'] }} border">
                    Estado: {{ $st['label'] }}
                </span>
            </div>
        </div>

        <div>
            <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-black uppercase tracking-wider bg-zinc-100 text-zinc-700 border border-zinc-200">
                Categoría: {{ $report->getCategoryLabelAttribute() }}
            </span>
            <h1 class="text-2xl md:text-3xl font-black text-zinc-950 mt-2">{{ $report->title }}</h1>
            <p class="text-xs text-zinc-400 mt-1">
                Registrado el {{ $report->created_at->format('d/m/Y H:i:s') }} (hace {{ $report->created_at->diffForHumans() }})
            </p>
        </div>
    </div>

    <!-- Contenido Principal: Descripción y Detalles Técnicos -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        
        <!-- Columna Izquierda: Descripción y Captura (2 cols) -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Descripción del Problema -->
            <div class="bg-white rounded-3xl p-6 md:p-8 border border-zinc-200 space-y-4">
                <h2 class="text-xs font-black uppercase tracking-wider text-zinc-400 border-b border-zinc-100 pb-3">
                    Descripción del Fallo / Pasos para Reproducir
                </h2>
                <div class="text-xs text-zinc-800 leading-relaxed whitespace-pre-line bg-zinc-50 p-4 rounded-2xl border border-zinc-200 font-medium">
{{ $report->description }}
                </div>

                @if($report->page_url)
                    <div class="p-3.5 rounded-2xl bg-zinc-50 border border-zinc-200 flex items-center justify-between gap-3">
                        <div class="truncate">
                            <span class="text-[10px] font-black uppercase tracking-wider text-zinc-400 block">URL de la Pantalla / Página Afectada</span>
                            <span class="text-xs font-mono text-zinc-700 truncate block mt-0.5">{{ $report->page_url }}</span>
                        </div>
                        <a href="{{ $report->page_url }}" target="_blank" class="px-3 py-1.5 text-xs font-bold text-zinc-700 bg-white hover:bg-zinc-100 border border-zinc-200 rounded-xl whitespace-nowrap transition-all inline-flex items-center gap-1">
                            <span>Abrir URL</span>
                            <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                        </a>
                    </div>
                @endif
            </div>

            <!-- Captura de Pantalla / Evidencia Adjunta -->
            @if($report->screenshot_path)
                <div class="bg-white rounded-3xl p-6 md:p-8 border border-zinc-200 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-xs font-black uppercase tracking-wider text-zinc-400">
                            Captura de Pantalla Adjunta
                        </h2>
                        <a href="{{ route('admin.bug-reports.screenshot', $report) }}" target="_blank" class="text-xs font-bold text-zinc-600 hover:text-black inline-flex items-center gap-1">
                            <span>Ver Imagen Completa</span>
                            <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                        </a>
                    </div>
                    <div class="rounded-2xl border border-zinc-200 overflow-hidden bg-zinc-950">
                        <img src="{{ route('admin.bug-reports.screenshot', $report) }}" alt="Captura del error" class="w-full max-h-[500px] object-contain">
                    </div>
                </div>
            @endif

            <!-- Datos Técnicos del Entorno -->
            <div class="bg-white rounded-3xl p-6 border border-zinc-200 space-y-3">
                <h3 class="text-xs font-black uppercase tracking-wider text-zinc-400">Metadatos del Sistema & Cliente</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div class="p-3 rounded-xl bg-zinc-50 border border-zinc-200">
                        <span class="text-[10px] text-zinc-400 font-bold block uppercase">Dirección IP</span>
                        <span class="font-mono text-zinc-800 font-bold mt-0.5 block">{{ $report->ip_address ?? 'No registrada' }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-zinc-50 border border-zinc-200">
                        <span class="text-[10px] text-zinc-400 font-bold block uppercase">Navegador / User Agent</span>
                        <span class="font-mono text-[11px] text-zinc-600 truncate block mt-0.5" title="{{ $report->user_agent }}">{{ $report->user_agent ?? 'No disponible' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Columna Derecha: Reportador & Formulario de Resolución (1 col) -->
        <div class="space-y-6">
            
            <!-- Tarjeta del Usuario que Reporta -->
            <div class="bg-white rounded-3xl p-6 border border-zinc-200 space-y-4">
                <h3 class="text-xs font-black uppercase tracking-wider text-zinc-400 border-b border-zinc-100 pb-3">
                    Información del Informante
                </h3>

                @if($report->user)
                    <div class="flex items-center gap-3">
                        @if($report->user->avatar)
                            <img src="{{ $report->user->avatar_url }}" alt="{{ $report->user->name }}" class="w-12 h-12 rounded-2xl object-cover border border-zinc-200">
                        @else
                            <div class="w-12 h-12 rounded-2xl bg-zinc-900 text-white flex items-center justify-center font-black text-sm">
                                {{ strtoupper(substr($report->user->name, 0, 2)) }}
                            </div>
                        @endif
                        <div class="truncate">
                            <a href="{{ route('admin.users.show', $report->user) }}" class="font-bold text-xs text-zinc-950 hover:underline block truncate">
                                {{ $report->user->name }}
                            </a>
                            <p class="text-[11px] text-zinc-400 truncate">@<span>{{ $report->user->username ?? 'sin_usuario' }}</span></p>
                            <p class="text-[10px] text-zinc-500 truncate">{{ $report->user->email }}</p>
                        </div>
                    </div>
                    <div class="pt-2 border-t border-zinc-100">
                        <a href="{{ route('admin.users.show', $report->user) }}" class="w-full py-2 px-3 text-center text-xs font-bold text-zinc-700 bg-zinc-100 hover:bg-zinc-200 rounded-xl border border-zinc-200 block transition-all">
                            Ver Expediente del Usuario →
                        </a>
                    </div>
                @else
                    <div class="p-3 rounded-xl bg-zinc-50 border border-zinc-200">
                        <span class="text-xs font-bold text-zinc-800 block">{{ $report->reporter_name ?: 'Visitante Anónimo' }}</span>
                        @if($report->reporter_email)
                            <span class="text-xs text-zinc-500 block mt-0.5">{{ $report->reporter_email }}</span>
                        @endif
                        <span class="text-[10px] text-zinc-400 block mt-1">Sin cuenta registrada activa al momento del reporte</span>
                    </div>
                @endif
            </div>

            <!-- Formulario de Gestión de Estado y Notas de Resolución -->
            <div class="bg-white rounded-3xl p-6 border border-zinc-200 space-y-4">
                <h3 class="text-xs font-black uppercase tracking-wider text-zinc-900 border-b border-zinc-100 pb-3">
                    Gestión & Resolución Técnica
                </h3>

                <form method="POST" action="{{ route('admin.bug-reports.update', $report) }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-zinc-600 mb-1.5">
                            Estado de la Incidencia *
                        </label>
                        <select name="status" required class="w-full px-3 py-2.5 text-xs font-bold bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all">
                            <option value="open" {{ old('status', $report->status) === 'open' ? 'selected' : '' }}>Abierto (Pendiente de revisión)</option>
                            <option value="in_progress" {{ old('status', $report->status) === 'in_progress' ? 'selected' : '' }}>En Revisión / En Desarrollo</option>
                            <option value="resolved" {{ old('status', $report->status) === 'resolved' ? 'selected' : '' }}>Resuelto (Solucionado)</option>
                            <option value="dismissed" {{ old('status', $report->status) === 'dismissed' ? 'selected' : '' }}>Descartado (No reproducible / Inválido)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-zinc-600 mb-1.5">
                            Notas Administrativas / Solución Técnica
                        </label>
                        <textarea name="admin_notes" rows="4" placeholder="Detalles de la solución aplicada, causa raíz o comentarios internos..." class="w-full px-3 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all">{{ old('admin_notes', $report->admin_notes) }}</textarea>
                    </div>

                    @if($report->status === 'resolved' && $report->resolver)
                        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-800">
                            <strong>Resuelto por:</strong> {{ $report->resolver->name }}<br>
                            <span class="text-[11px] text-emerald-700">El {{ $report->resolved_at->format('d/m/Y H:i') }}</span>
                        </div>
                    @endif

                    <button type="submit" class="w-full py-2.5 px-4 text-xs font-bold text-black bg-[#8be836] hover:bg-[#78cd2a] rounded-xl transition-all text-center">
                        Guardar Cambios de Incidencia
                    </button>
                </form>

                <!-- Eliminar Reporte -->
                <div class="pt-4 border-t border-zinc-100 flex justify-end">
                    <form action="{{ route('admin.bug-reports.destroy', $report) }}" method="POST" onsubmit="return confirm('¿Seguro que deseas eliminar permanentemente este reporte de error?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-xs font-bold text-rose-600 hover:text-rose-800">
                            Eliminar este reporte
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
