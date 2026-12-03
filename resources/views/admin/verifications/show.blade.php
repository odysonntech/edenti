@extends('layouts.admin')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <!-- Botón Volver -->
    <a href="{{ route('admin.verifications.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-zinc-500 hover:text-black transition-colors">
        <i data-lucide="arrow-left" class="w-4 h-4"></i>
        <span>Volver a Solicitudes de Verificación</span>
    </a>

    <!-- Tarjeta Principal de la Solicitud -->
    <div class="bg-white rounded-3xl border border-zinc-200/80 p-6 md:p-8 space-y-6">
        
        <!-- Encabezado con Usuario y Estado -->
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 border-b border-zinc-100 pb-5">
            <div class="flex items-center gap-4">
                <img 
                    src="{{ $verification->user->avatar_url }}" 
                    alt="{{ $verification->user->name }}" 
                    class="w-16 h-16 rounded-full object-cover border-2 border-zinc-200"
                >
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-xl font-black text-zinc-950">{{ $verification->user->name }}</h2>
                        @if($verification->user->isVerified())
                            <x-verified-badge size="w-5 h-5" />
                        @endif
                    </div>
                    <p class="text-xs text-zinc-400">{{ '@' . $verification->user->username }} • {{ $verification->user->email }}</p>
                    <a href="{{ $verification->user->profile_url }}" target="_blank" class="inline-flex items-center gap-1 text-[11px] font-bold text-sky-600 hover:underline mt-1">
                        <i data-lucide="external-link" class="w-3 h-3"></i>
                        <span>Ver Perfil Público</span>
                    </a>
                </div>
            </div>

            <!-- Estado -->
            <div>
                @if($verification->status === 'pending')
                    <span class="px-4 py-2 rounded-full bg-amber-100 text-amber-900 font-black text-xs uppercase tracking-wider flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                        <span>Pendiente de Revisión</span>
                    </span>
                @elseif($verification->status === 'approved')
                    <span class="px-4 py-2 rounded-full bg-sky-100 text-sky-800 font-black text-xs uppercase tracking-wider flex items-center gap-1.5">
                        <i data-lucide="check" class="w-4 h-4"></i>
                        <span>Verificada Oficialmente</span>
                    </span>
                @else
                    <span class="px-4 py-2 rounded-full bg-red-100 text-red-800 font-black text-xs uppercase tracking-wider flex items-center gap-1.5">
                        <i data-lucide="x" class="w-4 h-4"></i>
                        <span>Solicitud Rechazada</span>
                    </span>
                @endif
            </div>
        </div>

        <!-- Detalles de la Solicitud -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200/80">
                <span class="text-[10px] font-black uppercase tracking-wider text-zinc-400 block mb-1">Nombre Legal o Marca</span>
                <span class="text-sm font-bold text-zinc-900">{{ $verification->full_name }}</span>
            </div>

            <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200/80">
                <span class="text-[10px] font-black uppercase tracking-wider text-zinc-400 block mb-1">Categoría Declarada</span>
                <span class="text-sm font-bold text-zinc-900">{{ $verification->category_label }}</span>
            </div>
        </div>

        <!-- Motivo y Justificación -->
        <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200/80">
            <span class="text-[10px] font-black uppercase tracking-wider text-zinc-400 block mb-1">Motivo / Justificación</span>
            <p class="text-xs text-zinc-700 leading-relaxed whitespace-pre-line">{{ $verification->reason }}</p>
        </div>

        <!-- Enlaces y Presencia Web -->
        @if($verification->website_or_social_links)
            <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200/80">
                <span class="text-[10px] font-black uppercase tracking-wider text-zinc-400 block mb-1">Enlaces y Redes Oficiales</span>
                <p class="text-xs text-sky-700 font-mono whitespace-pre-line">{{ $verification->website_or_social_links }}</p>
            </div>
        @endif

        <!-- Documento de Identidad Oficial -->
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-zinc-700 block mb-2">Documento de Identidad Adjunto</span>
            @if($verification->document_path)
                @php
                    $isPdf = str_ends_with(strtolower($verification->document_path), '.pdf');
                    $docUrl = route('admin.verifications.document', $verification);
                @endphp

                <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-zinc-600 flex items-center gap-2">
                            <i data-lucide="{{ $isPdf ? 'file-text' : 'image' }}" class="w-4 h-4 text-zinc-500"></i>
                            <span>{{ basename($verification->document_path) }}</span>
                        </span>
                        <a 
                            href="{{ $docUrl }}" 
                            target="_blank" 
                            class="px-3.5 py-1.5 rounded-full bg-zinc-900 text-white font-bold text-xs flex items-center gap-1.5 hover:bg-black transition-colors"
                        >
                            <i data-lucide="download" class="w-3.5 h-3.5"></i>
                            <span>Abrir / Descargar</span>
                        </a>
                    </div>

                    @if(!$isPdf)
                        <div class="rounded-xl overflow-hidden border border-zinc-200 max-h-96 bg-zinc-900 flex items-center justify-center">
                            <img src="{{ $docUrl }}" alt="Documento de verificación" class="max-h-96 w-auto object-contain">
                        </div>
                    @endif
                </div>
            @else
                <p class="text-xs text-zinc-400 italic">No se adjuntó ningún documento oficial.</p>
            @endif
        </div>

        <!-- Notas de Moderación Previas -->
        @if($verification->admin_notes)
            <div class="p-4 rounded-2xl bg-zinc-100 border border-zinc-200 text-xs">
                <span class="text-[10px] font-black uppercase tracking-wider text-zinc-500 block mb-1">Notas Administrativas</span>
                <p class="text-zinc-800">{{ $verification->admin_notes }}</p>
                @if($verification->reviewer)
                    <p class="text-[10px] text-zinc-400 mt-1">Revisado por: {{ $verification->reviewer->name }} el {{ $verification->reviewed_at?->format('d/m/Y H:i') }}</p>
                @endif
            </div>
        @endif

        <!-- Botones de Acción para Administradores -->
        <div class="flex flex-wrap items-center justify-end gap-3 pt-4 border-t border-zinc-100">
            @if($verification->status !== 'approved')
                <form method="POST" action="{{ route('admin.verifications.approve', $verification) }}">
                    @csrf
                    <button 
                        type="submit" 
                        data-confirm-message="¿Aprobar y verificar oficialmente la cuenta de {{ $verification->user->name }}?"
                        onclick="return confirm(this.dataset.confirmMessage)" 
                        class="px-6 py-2.5 rounded-xl bg-sky-500 hover:bg-sky-600 text-white font-black text-xs flex items-center gap-2 transition-colors cursor-pointer"
                    >
                        <i data-lucide="check" class="w-4 h-4"></i>
                        <span>Aprobar y Verificar Cuenta</span>
                    </button>
                </form>
            @endif

            @if($verification->status !== 'rejected')
                <button 
                    type="button" 
                    onclick="document.getElementById('rejectDrawer').classList.toggle('hidden')" 
                    class="px-5 py-2.5 rounded-xl bg-red-50 hover:bg-red-100 text-red-600 font-bold text-xs flex items-center gap-2 transition-colors cursor-pointer"
                >
                    <i data-lucide="x" class="w-4 h-4"></i>
                    <span>Rechazar Solicitud</span>
                </button>
            @endif
        </div>

        <!-- Formulario de Rechazo Desplegable -->
        <div id="rejectDrawer" class="hidden p-4 rounded-2xl bg-red-50 border border-red-200 mt-4 space-y-3">
            <h4 class="text-xs font-black text-red-900 uppercase tracking-wider">Confirmar Rechazo con Explicación al Creador</h4>
            <form method="POST" action="{{ route('admin.verifications.reject', $verification) }}" class="space-y-3">
                @csrf
                <textarea 
                    name="admin_notes" 
                    rows="3" 
                    required 
                    placeholder="Escribe el motivo del rechazo (ej: Documento no legible, falta justificación de notoriedad, etc.)..." 
                    class="w-full px-3.5 py-2.5 text-xs font-medium bg-white border border-red-200 rounded-xl focus:outline-none focus:border-red-500"
                ></textarea>

                <div class="flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('rejectDrawer').classList.add('hidden')" class="px-4 py-2 text-xs font-bold text-zinc-600 hover:bg-zinc-100 rounded-xl">
                        Cancelar
                    </button>
                    <button type="submit" class="px-4 py-2 text-xs font-black text-white bg-red-600 hover:bg-red-700 rounded-xl">
                        Rechazar Solicitud
                    </button>
                </div>
            </form>
        </div>

    </div>

</div>
@endsection
