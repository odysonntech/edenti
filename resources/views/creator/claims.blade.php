@extends('layouts.creator')

@section('content')
<div 
    x-data="{ 
        showAppealModal: false,
        appealActionUrl: '',
        appealClaimTitle: '',
        appealWorkTitle: '',
        openAppeal(actionUrl, claimTitle, workTitle) {
            this.appealActionUrl = actionUrl;
            this.appealClaimTitle = claimTitle;
            this.appealWorkTitle = workTitle;
            this.showAppealModal = true;
        }
    }" 
    class="space-y-8"
>

    <!-- Encabezado -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-black text-zinc-950 tracking-tight flex items-center gap-2.5">
                <i data-lucide="scale" class="w-7 h-7 text-zinc-900"></i>
                <span>Reclamaciones de Derechos & Apelaciones</span>
            </h1>
            <p class="text-xs text-zinc-500 mt-1">
                Monitorea disputas de derechos de autor (DMCA), gestiona contra-notificaciones y apela bloqueos preventivos.
            </p>
        </div>
    </div>

    <!-- SECCIÓN 1: RECLAMACIONES RECIBIDAS CONTRA TUS RECURSOS -->
    <div class="bg-white rounded-[32px] p-6 md:p-8 border border-zinc-200/80 space-y-5">
        <div class="flex items-center justify-between border-b border-zinc-100 pb-4">
            <div>
                <h2 class="text-xl font-black text-zinc-950">Reclamaciones Recibidas ({{ $receivedClaims->count() }})</h2>
                <p class="text-xs text-zinc-500">Reportes de terceros sobre tu contenido musical, visual o gráfico.</p>
            </div>
            <span class="text-xs font-bold text-zinc-400">Protección Legal & DMCA</span>
        </div>

        @if($receivedClaims->count() > 0)
            <div class="space-y-4">
                @foreach($receivedClaims as $claim)
                    <div class="p-5 rounded-2xl border {{ $claim->status === 'upheld' ? 'border-red-200 bg-red-50/30' : ($claim->status === 'counter_claimed' ? 'border-amber-200 bg-amber-50/20' : 'border-zinc-200/80 bg-zinc-50/50') }} space-y-4">
                        
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2 flex-wrap mb-1">
                                    <span class="font-mono text-xs font-bold text-zinc-400">#{{ $claim->id }}</span>
                                    
                                    @if($claim->status === 'upheld')
                                        <span class="px-2.5 py-0.5 rounded-full bg-red-100 text-red-700 text-[10px] font-black uppercase tracking-wider border border-red-200">
                                            Reclamación Aceptada / Contenido Bloqueado
                                        </span>
                                    @elseif($claim->status === 'counter_claimed')
                                        <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-black uppercase tracking-wider border border-amber-300">
                                            Apelación en Revisión
                                        </span>
                                    @elseif($claim->status === 'rejected')
                                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold border border-emerald-200">
                                            Desestimada / A tu favor
                                        </span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-800 text-[10px] font-bold border border-blue-200">
                                            Bajo Investigación
                                        </span>
                                    @endif

                                    <span class="text-xs text-zinc-400">• {{ $claim->created_at->format('d/m/Y') }}</span>
                                </div>

                                <h3 class="text-base font-extrabold text-zinc-900">
                                    {{ $claim->product->title }}
                                    @if($claim->product_item_id && $claim->productItem)
                                        <span class="text-xs font-semibold text-zinc-600">(Ítem: {{ $claim->productItem->title }})</span>
                                    @endif
                                </h3>

                                <p class="text-xs text-zinc-600 mt-1">
                                    <strong>Obra alegada:</strong> {{ $claim->original_work_title }} 
                                    @if($claim->original_work_url)
                                        <a href="{{ $claim->original_work_url }}" target="_blank" class="text-blue-600 underline text-[11px] ml-1 inline-flex items-center gap-0.5"><span>Ver enlace</span><i data-lucide="arrow-up-right" class="w-3 h-3"></i></a>
                                    @endif
                                </p>
                            </div>

                            <!-- Botón de Apelación si no ha apelado o está bloqueado -->
                            <div>
                                @if(!$claim->counter_claim_text && $claim->status !== 'rejected')
                                    <button 
                                        type="button" 
                                        @click="openAppeal('{{ route('creator.claims.appeal', $claim) }}', '{{ addslashes($claim->product->title) }}', '{{ addslashes($claim->original_work_title) }}')"
                                        class="px-4 py-2 rounded-full bg-zinc-950 hover:bg-black text-white font-black text-xs transition-all inline-flex items-center gap-1.5 cursor-pointer"
                                    >
                                        <i data-lucide="scale" class="w-3.5 h-3.5"></i>
                                        <span>Presentar Apelación</span>
                                    </button>
                                @elseif($claim->counter_claim_text)
                                    <span class="px-3 py-1.5 rounded-full bg-zinc-200 text-zinc-700 font-bold text-xs inline-flex items-center gap-1.5">
                                        <i data-lucide="check" class="w-3.5 h-3.5"></i> Apelación Registrada
                                    </span>
                                @endif
                            </div>
                        </div>

                        <!-- Motivo de la reclamación -->
                        <div class="p-3.5 rounded-xl bg-white border border-zinc-200/80 text-xs text-zinc-700 leading-relaxed">
                            <span class="font-bold text-zinc-900 block mb-0.5">Descripción del Reclamante ({{ $claim->claimant_name }}):</span>
                            {{ $claim->description }}
                        </div>

                        <!-- Si el Creador ya envió Apelación -->
                        @if($claim->counter_claim_text)
                            <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-950 space-y-1">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-amber-900">Tu Apelación / Contra-notificación:</span>
                                    <span class="text-[10px] text-amber-700 font-mono">{{ $claim->counter_claim_submitted_at?->format('d/m/Y H:i') }}</span>
                                </div>
                                <p class="leading-relaxed">{{ $claim->counter_claim_text }}</p>

                                @if($claim->counter_claim_evidence_path)
                                    <div class="pt-1">
                                        <a href="{{ route('copyright.evidence', [$claim, 'appeal']) }}" target="_blank" class="text-amber-800 underline font-bold text-[11px] inline-flex items-center gap-1">
                                            <i data-lucide="paperclip" class="w-3.5 h-3.5"></i> Ver documento probatorio adjunto
                                        </a>
                                    </div>
                                @endif
                            </div>
                        @endif

                        @if($claim->admin_notes)
                            <div class="p-3 rounded-xl bg-zinc-100 text-xs text-zinc-700">
                                <strong>Resolución de Moderación:</strong> {{ $claim->admin_notes }}
                            </div>
                        @endif

                    </div>
                @endforeach
            </div>
        @else
            <div class="p-8 text-center text-zinc-400 text-xs rounded-2xl bg-zinc-50 border border-zinc-100 space-y-1">
                <div class="w-12 h-12 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto">
                    <i data-lucide="check-circle-2" class="w-6 h-6"></i>
                </div>
                <p class="font-bold text-zinc-700">Tu catálogo se encuentra completamente libre de reclamaciones</p>
                <p>No tienes reportes de infracción de derechos en ninguna de tus librerías ni ítems.</p>
            </div>
        @endif
    </div>

    <!-- SECCIÓN 2: RECLAMACIONES QUE TÚ HAS PRESENTADO CONTRA OTROS -->
    <div class="bg-white rounded-[32px] p-6 md:p-8 border border-zinc-200/80 space-y-5">
        <div class="flex items-center justify-between border-b border-zinc-100 pb-4">
            <div>
                <h2 class="text-xl font-black text-zinc-950">Reclamaciones Presentadas por Ti ({{ $submittedClaims->count() }})</h2>
                <p class="text-xs text-zinc-500">Historial de reportes emitidos para proteger tus derechos sobre obras originales.</p>
            </div>
        </div>

        @if($submittedClaims->count() > 0)
            <div class="space-y-3">
                @foreach($submittedClaims as $claim)
                    <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="font-extrabold text-sm text-zinc-900">{{ $claim->original_work_title }}</span>
                                <span class="px-2 py-0.5 rounded-full bg-zinc-200 text-zinc-700 font-bold text-[10px]">
                                    Estado: {{ ucfirst($claim->status) }}
                                </span>
                            </div>
                            <div class="text-zinc-500">
                                Recurso reportado: <strong>{{ $claim->product->title ?? 'Recurso' }}</strong> • Fecha: {{ $claim->created_at->format('d/m/Y') }}
                            </div>
                        </div>

                        <div>
                            @if($claim->status === 'upheld')
                                <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 font-bold text-xs">
                                    Infracción Aprobada (Contenido Bloqueado)
                                </span>
                            @elseif($claim->status === 'rejected')
                                <span class="px-3 py-1 rounded-full bg-red-100 text-red-800 font-bold text-xs">
                                    Reclamación Desestimada
                                </span>
                            @else
                                <span class="px-3 py-1 rounded-full bg-zinc-200 text-zinc-600 font-bold text-xs">
                                    En proceso de revisión
                                </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="p-6 text-center text-zinc-400 text-xs rounded-2xl bg-zinc-50 border border-zinc-100">
                No has presentado reclamaciones de derechos de autor contra otros usuarios.
            </div>
        @endif
    </div>

    <!-- MODAL DE APELACIÓN (Alpine.js) -->
    <div 
        x-show="showAppealModal" 
        x-cloak 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
        style="display: none;"
    >
        <div 
            @click.away="showAppealModal = false"
            x-show="showAppealModal"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            class="bg-white rounded-[32px] p-6 md:p-8 max-w-lg w-full border border-zinc-200/80 text-zinc-900 space-y-5 max-h-[90vh] overflow-y-auto"
        >
            <div class="flex items-center justify-between border-b border-zinc-100 pb-3">
                <div class="flex items-center gap-2">
                    <i data-lucide="scale" class="w-6 h-6 text-zinc-900 flex-shrink-0"></i>
                    <div>
                        <h3 class="text-base font-black text-zinc-950">Presentar Apelación / Contra-notificación</h3>
                        <p class="text-[11px] text-zinc-500">Defensa legal y alegatos ante una reclamación de derechos.</p>
                    </div>
                </div>
                <button type="button" @click="showAppealModal = false" class="text-zinc-400 hover:text-zinc-900 p-1 inline-flex items-center cursor-pointer" aria-label="Cerrar"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>

            <div>
                <p class="text-xs text-zinc-600">
                    Recurso afectado: <strong class="text-zinc-900" x-text="appealClaimTitle"></strong>
                </p>
                <p class="text-[11px] text-zinc-500 mt-0.5">
                    Obra reclamada: <span class="italic text-zinc-700" x-text="appealWorkTitle"></span>
                </p>
            </div>

            <form :action="appealActionUrl" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
                @csrf

                <!-- Alegatos del creador -->
                <div>
                    <label class="block font-bold text-zinc-700 uppercase tracking-wider mb-1 text-[11px]">
                        Tus Alegatos y Descargos Legales *
                    </label>
                    <textarea 
                        name="counter_claim_text" 
                        required 
                        rows="5"
                        placeholder="Explica detalladamente por qué consideras que esta reclamación es infundada, errónea o si cuentas con la licencia, autorización comercial, autoría original o derechos de uso legítimo (Fair Use)..."
                        class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl p-3 text-xs text-zinc-900 focus:outline-none focus:border-[#8be836]"
                    ></textarea>
                    <span class="text-[10px] text-zinc-400 block mt-1">Mínimo 30 caracteres. Sé lo más preciso posible.</span>
                </div>

                <!-- Archivo de prueba -->
                <div>
                    <label class="block font-bold text-zinc-700 uppercase tracking-wider mb-1 text-[11px]">
                        Archivo de Evidencia o Licencia (Opcional)
                    </label>
                    <input 
                        type="file" 
                        name="appeal_evidence" 
                        accept=".pdf,.png,.jpg,.jpeg,.zip,.wav,.mp3"
                        class="file-input file-input-bordered file-input-sm w-full rounded-xl bg-zinc-50 border-zinc-200"
                    >
                    <span class="text-[10px] text-zinc-400 block mt-1">PDF, Licencia comercial, comprobante de compra o Stems originales (Máx 20MB).</span>
                </div>

                <!-- Declaración de Buena Fe -->
                <div class="p-3 rounded-xl bg-zinc-50 border border-zinc-200/80 space-y-2">
                    <label class="flex items-start gap-2 cursor-pointer">
                        <input type="checkbox" required class="checkbox checkbox-sm checkbox-success rounded mt-0.5">
                        <span class="text-[11px] text-zinc-600 leading-tight">
                            Declaro bajo pena de perjurio que soy el autor legítimo de este material o que cuento con las licencias y autorizaciones requeridas para su distribución en edenti.
                        </span>
                    </label>
                </div>

                <!-- Botones -->
                <div class="pt-2 flex items-center justify-end gap-2">
                    <button 
                        type="button" 
                        @click="showAppealModal = false"
                        class="px-4 py-2 rounded-full text-zinc-500 hover:text-zinc-900 font-bold text-xs"
                    >
                        Cancelar
                    </button>
                    <button 
                        type="submit" 
                        class="px-6 py-2.5 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs transition-all cursor-pointer"
                    >
                        Enviar Apelación al Equipo Legal
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
