@extends('layouts.admin')

@section('content')
<div class="space-y-6">

    <!-- Encabezado del Módulo -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-black text-zinc-950 tracking-tight flex items-center gap-2.5">
                <i data-lucide="badge-check" class="w-8 h-8 text-sky-500 fill-sky-500 text-white stroke-[2.5]"></i>
                <span>Solicitudes de Verificación</span>
            </h1>
            <p class="text-xs text-zinc-500 mt-1">
                Gestiona las solicitudes de verificación oficial de creadores, marcas y productores (estilo YouTube, Meta y X).
            </p>
        </div>
    </div>

    <!-- Filtros por Estado con Swiper -->
    <x-pill-swiper>
        <div class="swiper-slide">
            <a 
                href="{{ route('admin.verifications.index', ['status' => 'all']) }}" 
                @if($status === 'all') data-active-pill="true" @endif
                class="px-4 py-2 rounded-full text-xs font-black transition-all flex items-center gap-1.5 whitespace-nowrap {{ $status === 'all' ? 'bg-zinc-950 text-white' : 'bg-white text-zinc-600 hover:bg-zinc-100 border border-zinc-200' }}"
            >
                <span>Todos</span>
                <span class="px-1.5 py-0.2 rounded-full bg-zinc-800 text-[10px] text-zinc-300">{{ $counts['all'] }}</span>
            </a>
        </div>

        <div class="swiper-slide">
            <a 
                href="{{ route('admin.verifications.index', ['status' => 'pending']) }}" 
                @if($status === 'pending') data-active-pill="true" @endif
                class="px-4 py-2 rounded-full text-xs font-black transition-all flex items-center gap-1.5 whitespace-nowrap {{ $status === 'pending' ? 'bg-amber-500 text-zinc-950' : 'bg-white text-zinc-600 hover:bg-zinc-100 border border-zinc-200' }}"
            >
                <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                <span>Pendientes</span>
                <span class="px-1.5 py-0.2 rounded-full bg-amber-200 text-amber-900 text-[10px]">{{ $counts['pending'] }}</span>
            </a>
        </div>

        <div class="swiper-slide">
            <a 
                href="{{ route('admin.verifications.index', ['status' => 'approved']) }}" 
                @if($status === 'approved') data-active-pill="true" @endif
                class="px-4 py-2 rounded-full text-xs font-black transition-all flex items-center gap-1.5 whitespace-nowrap {{ $status === 'approved' ? 'bg-sky-500 text-white' : 'bg-white text-zinc-600 hover:bg-zinc-100 border border-zinc-200' }}"
            >
                <i data-lucide="check" class="w-3.5 h-3.5"></i>
                <span>Aprobadas</span>
                <span class="px-1.5 py-0.2 rounded-full bg-sky-200 text-sky-900 text-[10px]">{{ $counts['approved'] }}</span>
            </a>
        </div>

        <div class="swiper-slide">
            <a 
                href="{{ route('admin.verifications.index', ['status' => 'rejected']) }}" 
                @if($status === 'rejected') data-active-pill="true" @endif
                class="px-4 py-2 rounded-full text-xs font-black transition-all flex items-center gap-1.5 whitespace-nowrap {{ $status === 'rejected' ? 'bg-red-500 text-white' : 'bg-white text-zinc-600 hover:bg-zinc-100 border border-zinc-200' }}"
            >
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                <span>Rechazadas</span>
                <span class="px-1.5 py-0.2 rounded-full bg-red-200 text-red-900 text-[10px]">{{ $counts['rejected'] }}</span>
            </a>
        </div>
    </x-pill-swiper>

    <!-- Tabla de Solicitudes -->
    <div class="bg-white rounded-3xl border border-zinc-200/80 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-zinc-50 border-b border-zinc-100 text-zinc-400 uppercase tracking-wider text-[10px] font-black">
                    <tr>
                        <th class="py-3.5 px-5">Usuario / Solicitante</th>
                        <th class="py-3.5 px-4">Categoría</th>
                        <th class="py-3.5 px-4">Documento / Prueba</th>
                        <th class="py-3.5 px-4">Motivo / Justificación</th>
                        <th class="py-3.5 px-4">Estado</th>
                        <th class="py-3.5 px-4">Fecha</th>
                        <th class="py-3.5 px-5 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse($requests as $req)
                        <tr class="hover:bg-zinc-50/60 transition-colors">
                            
                            <!-- Usuario -->
                            <td class="py-4 px-5">
                                <div class="flex items-center gap-3">
                                    <img 
                                        src="{{ $req->user->avatar_url }}" 
                                        alt="{{ $req->user->name }}" 
                                        class="w-10 h-10 rounded-full object-cover border border-zinc-200 flex-shrink-0"
                                    >
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <a href="{{ $req->user->profile_url }}" target="_blank" class="font-bold text-zinc-900 hover:underline truncate">
                                                {{ $req->user->name }}
                                            </a>
                                            @if($req->user->isVerified())
                                                <x-verified-badge size="w-3.5 h-3.5" />
                                            @endif
                                        </div>
                                        <p class="text-[11px] text-zinc-400 truncate">{{ '@' . $req->user->username }}</p>
                                        <p class="text-[10px] text-zinc-500 font-semibold mt-0.5">Legal: {{ $req->full_name }}</p>
                                    </div>
                                </div>
                            </td>

                            <!-- Categoría -->
                            <td class="py-4 px-4 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full bg-zinc-100 text-zinc-800 font-bold text-[11px]">
                                    {{ $req->category_label }}
                                </span>
                            </td>

                            <!-- Documento Oficial -->
                            <td class="py-4 px-4 whitespace-nowrap">
                                @if($req->document_path)
                                    <a 
                                        href="{{ route('admin.verifications.document', $req) }}" 
                                        target="_blank" 
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-zinc-100 hover:bg-zinc-200 text-zinc-800 font-bold text-xs transition-colors"
                                    >
                                        <i data-lucide="file-text" class="w-3.5 h-3.5 text-zinc-600"></i>
                                        <span>Ver Doc</span>
                                    </a>
                                @else
                                    <span class="text-zinc-400 italic text-[11px]">Sin adjunto</span>
                                @endif
                            </td>

                            <!-- Motivo / Justificación -->
                            <td class="py-4 px-4 max-w-xs">
                                <p class="text-xs text-zinc-600 line-clamp-2" title="{{ $req->reason }}">
                                    {{ $req->reason }}
                                </p>
                                @if($req->website_or_social_links)
                                    <p class="text-[10px] text-sky-600 font-medium truncate mt-1">
                                        {{ $req->website_or_social_links }}
                                    </p>
                                @endif
                            </td>

                            <!-- Estado -->
                            <td class="py-4 px-4 whitespace-nowrap">
                                @if($req->status === 'pending')
                                    <span class="px-3 py-1 rounded-full bg-amber-100 text-amber-900 font-black text-[10px] uppercase tracking-wider flex items-center gap-1 w-max">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                        <span>Pendiente</span>
                                    </span>
                                @elseif($req->status === 'approved')
                                    <span class="px-3 py-1 rounded-full bg-sky-100 text-sky-800 font-black text-[10px] uppercase tracking-wider flex items-center gap-1 w-max">
                                        <i data-lucide="check" class="w-3 h-3"></i>
                                        <span>Aprobada</span>
                                    </span>
                                @else
                                    <span class="px-3 py-1 rounded-full bg-red-100 text-red-800 font-black text-[10px] uppercase tracking-wider flex items-center gap-1 w-max">
                                        <i data-lucide="x" class="w-3 h-3"></i>
                                        <span>Rechazada</span>
                                    </span>
                                @endif
                            </td>

                            <!-- Fecha -->
                            <td class="py-4 px-4 whitespace-nowrap text-zinc-500 text-[11px]">
                                {{ $req->created_at->format('d/m/Y H:i') }}
                            </td>

                            <!-- Acciones -->
                            <td class="py-4 px-5 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a 
                                        href="{{ route('admin.verifications.show', $req) }}" 
                                        class="p-2 rounded-xl text-zinc-600 hover:text-black hover:bg-zinc-100 transition-colors"
                                        title="Ver detalles completos"
                                    >
                                        <i data-lucide="eye" class="w-4 h-4"></i>
                                    </a>

                                    @if($req->status === 'pending')
                                        <!-- Aprobar directamente -->
                                        <form method="POST" action="{{ route('admin.verifications.approve', $req) }}" class="inline">
                                            @csrf
                                            <button 
                                                type="submit" 
                                                data-confirm-message="¿Aprobar y verificar oficialmente la cuenta de {{ $req->user->name }}?"
                                                onclick="return confirm(this.dataset.confirmMessage)" 
                                                class="px-3 py-1.5 rounded-xl bg-sky-500 hover:bg-sky-600 text-white font-bold text-xs flex items-center gap-1 transition-colors cursor-pointer"
                                                title="Aprobar Verificación"
                                            >
                                                <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                                <span>Aprobar</span>
                                            </button>
                                        </form>

                                        <!-- Botón Rechazar (Abre modal) -->
                                        <button 
                                            type="button" 
                                            data-req-id="{{ $req->id }}"
                                            data-user-name="{{ $req->user->name }}"
                                            onclick="openRejectModal(this.dataset.reqId, this.dataset.userName)"
                                            class="px-3 py-1.5 rounded-xl bg-zinc-100 hover:bg-red-50 text-zinc-700 hover:text-red-600 font-bold text-xs flex items-center gap-1 transition-colors cursor-pointer"
                                            title="Rechazar con explicación"
                                        >
                                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                            <span>Rechazar</span>
                                        </button>
                                    @endif
                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-zinc-400">
                                <i data-lucide="shield" class="w-10 h-10 mx-auto mb-2 text-zinc-300"></i>
                                <p class="text-sm font-bold text-zinc-600">No hay solicitudes de verificación registradas</p>
                                <p class="text-xs mt-0.5">Las solicitudes de los creadores aparecerán aquí para tu revisión.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($requests->hasPages())
            <div class="p-4 border-t border-zinc-100">
                {{ $requests->links() }}
            </div>
        @endif
    </div>

</div>

<!-- Modal para Rechazar Solicitud con Explicación -->
<div 
    id="rejectModal" 
    class="fixed inset-0 z-[9999] bg-black/60 backdrop-blur-sm items-center justify-center p-4 overflow-y-auto"
    style="display: none;"
    onclick="if(event.target === this) closeRejectModal()"
>
    <div class="bg-white rounded-3xl p-6 md:p-8 max-w-md w-full border border-zinc-200 my-8 relative" onclick="event.stopPropagation()">
        
        <div class="flex items-start justify-between border-b border-zinc-100 pb-3 mb-4">
            <h3 class="text-base font-black text-zinc-950 flex items-center gap-2">
                <i data-lucide="alert-circle" class="w-5 h-5 text-red-600"></i>
                <span>Rechazar Solicitud de Verificación</span>
            </h3>
            <button type="button" onclick="closeRejectModal()" class="p-1.5 rounded-xl text-zinc-400 hover:text-black hover:bg-zinc-100 transition-colors cursor-pointer" aria-label="Cerrar"><i data-lucide="x" class="w-4 h-4"></i></button>
        </div>

        <p class="text-xs text-zinc-600 mb-3" id="rejectModalUserText">
            Indica el motivo por el cual no se aprueba la verificación. Esta explicación se enviará directamente al usuario mediante notificación.
        </p>

        <form id="rejectModalForm" method="POST" action="" class="space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-zinc-700 mb-1">
                    Motivo del Rechazo *
                </label>
                <textarea 
                    name="admin_notes" 
                    rows="3" 
                    required 
                    placeholder="Ej: El documento adjunto no es legible o aún no cuentas con suficientes librerías activas..." 
                    class="w-full px-3.5 py-2.5 text-xs font-medium bg-zinc-50 border border-zinc-200 rounded-xl focus:bg-white focus:border-zinc-950 outline-none transition-all"
                ></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-zinc-100">
                <button type="button" onclick="closeRejectModal()" class="px-4 py-2 text-xs font-bold text-zinc-600 hover:bg-zinc-100 rounded-xl cursor-pointer">
                    Cancelar
                </button>
                <button type="submit" class="px-4 py-2 text-xs font-black text-white bg-red-600 hover:bg-red-700 rounded-xl cursor-pointer">
                    Confirmar Rechazo
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openRejectModal(id, userName) {
    const modal = document.getElementById('rejectModal');
    const form = document.getElementById('rejectModalForm');
    const text = document.getElementById('rejectModalUserText');

    form.action = `/admin/verifications/${id}/reject`;
    text.textContent = `Indica el motivo por el cual no se aprueba la verificación de ${userName}.`;
    modal.style.display = 'flex';
}

function closeRejectModal() {
    const modal = document.getElementById('rejectModal');
    if (modal) modal.style.display = 'none';
}
</script>
@endsection
