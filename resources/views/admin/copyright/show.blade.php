@extends('layouts.admin')

@section('content')
<div class="space-y-6">

    <!-- Header -->
    <div class="bg-white rounded-[32px] p-6 md:p-8 border border-zinc-200/80 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <a href="{{ route('admin.copyright.index') }}" class="text-xs font-bold text-zinc-500 hover:text-zinc-950 inline-flex items-center gap-1 mb-2">
                ← Volver a Lista de Reclamaciones
            </a>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl md:text-3xl font-black text-zinc-950">Expediente de Reclamación #{{ $claim->id }}</h1>
                <span class="px-3 py-1 rounded-full text-xs font-black uppercase border {{ $claim->status_badge['bg'] }}">
                    {{ $claim->status_badge['label'] }}
                </span>
            </div>
            <p class="text-xs text-zinc-500 mt-1">
                Registrado el {{ $claim->created_at->format('d/m/Y \a \l\a\s H:i') }} • Vía Notificación DMCA Digital
            </p>
        </div>

        <div class="flex items-center gap-2">
            <span class="text-xs text-zinc-400">Tipo: <strong>{{ ucfirst($claim->infringement_type) }}</strong></span>
        </div>
    </div>

    @if(session('status'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
            {{ session('status') }}
        </div>
    @endif

    <!-- Comparativa: Obra Original vs Contenido Reclamado -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start">
        
        <!-- Tarjeta 1: Obra Original Protegida (Reclamante) -->
        <div class="bg-white rounded-[32px] p-6 border border-zinc-200/80 space-y-4">
            <div class="flex items-center gap-2 border-b border-zinc-100 pb-3">
                <i data-lucide="music" class="w-5 h-5 text-zinc-900"></i>
                <div>
                    <h3 class="font-black text-sm text-zinc-950">Obra Original Protegida</h3>
                    <p class="text-[11px] text-zinc-500">Datos provistos por el titular de los derechos</p>
                </div>
            </div>

            <div class="space-y-3 text-xs">
                <div>
                    <span class="text-zinc-400 block font-semibold">Título de la Obra:</span>
                    <span class="font-black text-zinc-950 text-sm">{{ $claim->original_work_title }}</span>
                </div>

                <div>
                    <span class="text-zinc-400 block font-semibold">Enlace de Prueba Oficial:</span>
                    <a href="{{ $claim->original_work_url }}" target="_blank" class="text-blue-600 hover:underline font-bold break-all inline-flex items-center gap-1 mt-0.5">
                        <span>{{ $claim->original_work_url }}</span>
                        <i data-lucide="arrow-up-right" class="w-3.5 h-3.5 shrink-0"></i>
                    </a>
                </div>

                <div class="grid grid-cols-2 gap-2 pt-1 border-t border-zinc-100">
                    <div>
                        <span class="text-zinc-400 block font-semibold">Titular / Reclamante:</span>
                        <span class="font-bold text-zinc-900">{{ $claim->claimant_name }}</span>
                    </div>

                    <div>
                        <span class="text-zinc-400 block font-semibold">Correo de Contacto:</span>
                        <span class="font-bold text-zinc-900">{{ $claim->claimant_email }}</span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <span class="text-zinc-400 block font-semibold">Rol del Reclamante:</span>
                        <span class="font-semibold text-zinc-800 uppercase text-[11px]">{{ $claim->claimant_type }}</span>
                    </div>

                    <div>
                        <span class="text-zinc-400 block font-semibold">Empresa / Sello:</span>
                        <span class="font-semibold text-zinc-800">{{ $claim->claimant_company ?? 'Independiente' }}</span>
                    </div>
                </div>

                <div class="p-3 bg-zinc-50 rounded-2xl border border-zinc-100 text-[11px] space-y-1">
                    <span class="font-bold text-zinc-700 block">Firma Electrónica Legal:</span>
                    <p class="font-mono font-bold text-zinc-900">{{ $claim->signature }}</p>
                    <span class="text-zinc-400 block text-[10px]">Declaración bajo pena de perjurio confirmada.</span>
                </div>
            </div>
        </div>

        <!-- Tarjeta 2: Contenido Señalado en Edenti -->
        <div class="bg-white rounded-[32px] p-6 border border-zinc-200/80 space-y-4">
            <div class="flex items-center gap-2 border-b border-zinc-100 pb-3">
                <i data-lucide="package" class="w-5 h-5 text-zinc-900"></i>
                <div>
                    <h3 class="font-black text-sm text-zinc-950">Contenido Señalado en Edenti</h3>
                    <p class="text-[11px] text-zinc-500">Recurso o ítem reportado por el reclamante</p>
                </div>
            </div>

            <div class="space-y-3 text-xs">
                <div>
                    <span class="text-zinc-400 block font-semibold">Librería Principal:</span>
                    <a href="{{ route('admin.libraries.show', $claim->product) }}" class="font-black text-zinc-950 text-sm hover:underline">
                        {{ $claim->product->title }}
                    </a>
                    <span class="badge badge-sm mt-1 {{ $claim->product->isBlocked() ? 'badge-error text-white' : 'badge-success text-white' }}">
                        Estado Librería: {{ $claim->product->status }}
                    </span>
                </div>

                <div>
                    <span class="text-zinc-400 block font-semibold">Alcance del Reclamo:</span>
                    @if($claim->product_item_id && $claim->productItem)
                        <div class="p-3 bg-zinc-50 rounded-2xl border border-zinc-200 mt-1 space-y-2">
                            <span class="font-black text-zinc-900 block">Ítem Específico: {{ $claim->productItem->title }}</span>
                            <span class="text-zinc-500 text-[11px] block">Tipo: {{ $claim->productItem->type_label }} • Archivo: {{ $claim->productItem->file_name }}</span>
                            @if($claim->productItem->preview_file_path)
                                <div>
                                    <span class="text-[10px] text-zinc-400 block mb-1">Preescucha de Demo:</span>
                                    <audio controls class="w-full h-8" src="{{ $claim->productItem->preview_url }}"></audio>
                                </div>
                            @endif
                            <span class="badge badge-sm {{ $claim->productItem->isBlocked() ? 'badge-error text-white' : 'badge-success text-white' }}">
                                Estado Ítem: {{ $claim->productItem->status }}
                            </span>
                        </div>
                    @else
                        <span class="font-bold text-zinc-900">Reclamación sobre toda la librería completa</span>
                    @endif
                </div>

                <div class="pt-1 border-t border-zinc-100">
                    <span class="text-zinc-400 block font-semibold">Vendedor / Creador en Edenti:</span>
                    <span class="font-bold text-zinc-900">{{ $claim->product->user->name }}</span>
                    <span class="text-zinc-500 block text-[11px]">{{ $claim->product->user->email }}</span>
                </div>
            </div>
        </div>

    </div>

    <!-- Detalle de la Infracción -->
    <div class="bg-white rounded-[32px] p-6 md:p-8 border border-zinc-200/80 space-y-3">
        <h3 class="font-black text-sm uppercase tracking-wider text-zinc-900">
            Descripción y Pruebas de la Infracción
        </h3>
        <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200 text-xs text-zinc-800 leading-relaxed whitespace-pre-wrap">
            {{ $claim->description }}
        </div>
        @if($claim->evidence_file_path)
            <div class="pt-1">
                <a href="{{ route('copyright.evidence', [$claim, 'claim']) }}" target="_blank" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-zinc-100 text-zinc-900 font-bold text-xs hover:bg-zinc-200 transition-colors">
                    <i data-lucide="paperclip" class="w-3.5 h-3.5"></i>
                    <span>Ver Archivo de Evidencia del Reclamante</span>
                    <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                </a>
            </div>
        @endif
    </div>

    <!-- Contra-notificación / Disputa del Creador (Si existe) -->
    @if($claim->counter_claim_text)
        <div class="bg-amber-50/70 rounded-[32px] p-6 md:p-8 border border-amber-200 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="font-black text-sm uppercase tracking-wider text-amber-950 flex items-center gap-2">
                    <i data-lucide="shield-alert" class="w-4 h-4"></i> Apelación / Contra-notificación enviada por el Creador
                </h3>
                <span class="text-[11px] text-amber-800 font-bold">
                    Enviada el {{ $claim->counter_claim_submitted_at?->format('d/m/Y H:i') }}
                </span>
            </div>
            <div class="p-4 rounded-2xl bg-white border border-amber-200 text-xs text-zinc-800 leading-relaxed whitespace-pre-wrap">
                {{ $claim->counter_claim_text }}
            </div>

            @if($claim->counter_claim_evidence_path)
                <div class="pt-1">
                    <a href="{{ route('copyright.evidence', [$claim, 'appeal']) }}" target="_blank" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-amber-100 text-amber-900 font-bold text-xs hover:bg-amber-200 transition-colors">
                        <i data-lucide="paperclip" class="w-3.5 h-3.5"></i>
                        <span>Ver Archivo de Prueba Adjunto de la Apelación</span>
                        <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            @endif
        </div>
    @endif

    <!-- Panel de Resolución para el Moderador -->
    <div class="bg-white rounded-[32px] p-6 md:p-8 border border-zinc-200/80 space-y-5">
        <h3 class="font-black text-base text-zinc-950 flex items-center gap-2">
            <i data-lucide="scale" class="w-5 h-5 text-zinc-900"></i> Resolución y Decisión de Moderación
        </h3>
        <p class="text-xs text-zinc-500">
            Determina la validez de la reclamación o apelación. Si la aceptas, el contenido infringente se bloqueará; si aceptas la apelación, se restaurará inmediatamente.
        </p>

        <form action="{{ route('admin.copyright.resolve', $claim) }}" method="POST" class="space-y-4">
            @csrf
            
            <div>
                <label class="block text-xs font-bold text-zinc-700 mb-1.5">Notas de Resolución (Internas o para las partes)</label>
                <textarea name="admin_notes" rows="3" placeholder="Explica la justificación de la decisión tomada..." class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl p-3 text-xs focus:outline-none focus:ring-1 focus:ring-[#8be836]">{{ $claim->admin_notes }}</textarea>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                @if($claim->counter_claim_text && $claim->status === 'counter_claimed')
                    <!-- Acciones Especiales de Apelación -->
                    <button 
                        type="submit" 
                        name="action" 
                        value="accept_appeal"
                        class="px-6 py-3 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs transition-all cursor-pointer flex items-center gap-1.5"
                        onclick="return confirm('¿Aprobar apelación y restaurar el contenido a estado publicado?');"
                    >
                        <i data-lucide="check-circle-2" class="w-4 h-4"></i> Aprobar Apelación y Desbloquear Contenido
                    </button>

                    <button 
                        type="submit" 
                        name="action" 
                        value="reject_appeal"
                        class="px-6 py-3 rounded-full bg-red-600 hover:bg-red-700 text-white font-black text-xs transition-all cursor-pointer flex items-center gap-1.5"
                        onclick="return confirm('¿Rechazar la apelación del creador y mantener el bloqueo del contenido?');"
                    >
                        <i data-lucide="x-circle" class="w-4 h-4"></i> Rechazar Apelación y Mantener Bloqueo
                    </button>
                @endif

                <!-- Aceptar y Bloquear -->
                <button 
                    type="submit" 
                    name="action" 
                    value="uphold_and_block"
                    class="px-5 py-3 rounded-full bg-red-600 hover:bg-red-700 text-white font-black text-xs transition-all cursor-pointer flex items-center gap-1.5"
                    onclick="return confirm('¿Confirmas que la infracción es válida? El contenido (librería o ítem) será BLOQUEADO inmediatamente.');"
                >
                    <i data-lucide="ban" class="w-4 h-4"></i> Aceptar Reclamación y Bloquear Contenido
                </button>

                <!-- Poner en Revisión -->
                <button 
                    type="submit" 
                    name="action" 
                    value="under_review"
                    class="px-5 py-3 rounded-full bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs transition-colors cursor-pointer"
                >
                    Poner en Revisión
                </button>

                <!-- Desestimar / Rechazar -->
                <button 
                    type="submit" 
                    name="action" 
                    value="reject"
                    class="px-5 py-3 rounded-full bg-zinc-200 hover:bg-zinc-300 text-zinc-800 font-bold text-xs transition-colors cursor-pointer"
                >
                    Desestimar / Rechazar Reclamación
                </button>

                <!-- Restaurar si estaba bloqueado -->
                @if($claim->status === 'upheld' || $claim->product->isBlocked() || ($claim->productItem && $claim->productItem->isBlocked()))
                    <button 
                        type="submit" 
                        name="action" 
                        value="restore"
                        class="px-5 py-3 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs transition-colors cursor-pointer"
                        onclick="return confirm('¿Deseas reactivar y publicar el contenido previamente bloqueado?');"
                    >
                        <i data-lucide="rotate-ccw" class="w-4 h-4"></i> Restaurar Contenido Bloqueado
                    </button>
                @endif
            </div>
        </form>

        @if($claim->resolved_at)
            <div class="text-[11px] text-zinc-400 pt-2 border-t border-zinc-100">
                Resuelto el {{ $claim->resolved_at->format('d/m/Y H:i') }} por <strong class="text-zinc-600">{{ $claim->resolver?->name ?? 'Admin' }}</strong>
            </div>
        @endif
    </div>

</div>
@endsection
