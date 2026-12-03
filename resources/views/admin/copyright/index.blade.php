@extends('layouts.admin')

@section('content')
<div class="space-y-6">

    <!-- Header -->
    <div class="bg-white rounded-[32px] p-6 md:p-8 border border-zinc-200/80 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="inline-block px-3 py-1 rounded-full bg-red-100 text-red-700 text-[10px] font-black uppercase tracking-wider">
                    Módulo Legal & DMCA
                </span>
                <span class="text-xs text-zinc-400 font-bold">• Reclamaciones de Propiedad Intelectual</span>
            </div>
            <h1 class="text-2xl md:text-3xl font-black text-zinc-950 tracking-tight">Reclamaciones de Derechos de Autor</h1>
            <p class="text-xs text-zinc-500 mt-1">Gestión de disputas por plagio, samples no autorizados, robo de audio o arte conforme a estándares DMCA.</p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('admin.libraries.index') }}" class="px-4 py-2.5 rounded-full bg-zinc-100 hover:bg-zinc-200 text-zinc-800 text-xs font-bold transition-colors">
                ← Volver a Librerías
            </a>
        </div>
    </div>

    <!-- Filtros por Estado -->
    <div class="grid grid-cols-2 sm:grid-cols-6 gap-3">
        <a href="{{ route('admin.copyright.index') }}" class="p-4 rounded-2xl border {{ !$status || $status === 'all' ? 'border-zinc-950 bg-zinc-950 text-white' : 'border-zinc-200/80 bg-white text-zinc-900' }} transition-all">
            <span class="text-[10px] font-bold uppercase tracking-wider block opacity-70">Todas</span>
            <span class="text-2xl font-black">{{ $counts['all'] }}</span>
        </a>

        <a href="{{ route('admin.copyright.index', ['status' => 'pending']) }}" class="p-4 rounded-2xl border {{ $status === 'pending' ? 'border-amber-500 bg-amber-500 text-white' : 'border-zinc-200/80 bg-white text-amber-800' }} transition-all">
            <span class="text-[10px] font-bold uppercase tracking-wider block opacity-70">Pendientes</span>
            <span class="text-2xl font-black">{{ $counts['pending'] }}</span>
        </a>

        <a href="{{ route('admin.copyright.index', ['status' => 'counter_claimed']) }}" class="p-4 rounded-2xl border {{ $status === 'counter_claimed' ? 'border-purple-600 bg-purple-600 text-white' : 'border-zinc-200/80 bg-white text-purple-700' }} transition-all">
            <span class="text-[10px] font-bold uppercase tracking-wider opacity-70 flex items-center gap-1"><i data-lucide="scale" class="w-3 h-3"></i><span>Apeladas</span></span>
            <span class="text-2xl font-black">{{ $counts['counter_claimed'] ?? 0 }}</span>
        </a>

        <a href="{{ route('admin.copyright.index', ['status' => 'under_review']) }}" class="p-4 rounded-2xl border {{ $status === 'under_review' ? 'border-blue-600 bg-blue-600 text-white' : 'border-zinc-200/80 bg-white text-blue-700' }} transition-all">
            <span class="text-[10px] font-bold uppercase tracking-wider block opacity-70">En Revisión</span>
            <span class="text-2xl font-black">{{ $counts['under_review'] }}</span>
        </a>

        <a href="{{ route('admin.copyright.index', ['status' => 'upheld']) }}" class="p-4 rounded-2xl border {{ $status === 'upheld' ? 'border-red-600 bg-red-600 text-white' : 'border-zinc-200/80 bg-white text-red-700' }} transition-all">
            <span class="text-[10px] font-bold uppercase tracking-wider block opacity-70">Aceptadas (Bloqueado)</span>
            <span class="text-2xl font-black">{{ $counts['upheld'] }}</span>
        </a>

        <a href="{{ route('admin.copyright.index', ['status' => 'rejected']) }}" class="p-4 rounded-2xl border {{ $status === 'rejected' ? 'border-zinc-400 bg-zinc-100 text-zinc-800' : 'border-zinc-200/80 bg-white text-zinc-600' }} transition-all">
            <span class="text-[10px] font-bold uppercase tracking-wider block opacity-70">Desestimadas</span>
            <span class="text-2xl font-black">{{ $counts['rejected'] }}</span>
        </a>
    </div>

    @if(session('status'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
            {{ session('status') }}
        </div>
    @endif

    <!-- Tabla de Reclamaciones -->
    <div class="bg-white rounded-[32px] p-6 border border-zinc-200/80 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table w-full text-xs">
                <thead>
                    <tr class="text-zinc-400 border-b border-zinc-100 uppercase tracking-wider text-[10px]">
                        <th>ID</th>
                        <th>Reclamante</th>
                        <th>Obra Original Protegida</th>
                        <th>Contenido en Edenti</th>
                        <th>Tipo de Infracción</th>
                        <th>Estado</th>
                        <th>Fecha</th>
                        <th class="text-right">Acción</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse($claims as $claim)
                        <tr class="hover:bg-zinc-50/60 {{ $claim->status === 'upheld' ? 'bg-red-50/20' : '' }}">
                            <td class="font-mono font-bold text-zinc-400">#{{ $claim->id }}</td>
                            <td>
                                <div class="font-extrabold text-zinc-900">{{ $claim->claimant_name }}</div>
                                <span class="text-[11px] text-zinc-500 block">{{ $claim->claimant_email }}</span>
                                <span class="text-[10px] text-zinc-400 uppercase font-semibold">{{ $claim->claimant_type }}</span>
                            </td>
                            <td>
                                <div class="font-bold text-zinc-900">{{ $claim->original_work_title }}</div>
                                <a href="{{ $claim->original_work_url }}" target="_blank" class="text-[11px] text-blue-600 hover:underline inline-flex items-center gap-1 font-semibold">
                                    <span>Enlace de prueba</span>
                                    <i data-lucide="arrow-up-right" class="w-3 h-3"></i>
                                </a>
                            </td>
                            <td>
                                <div class="font-bold text-zinc-900">
                                    {{ $claim->product->title }}
                                </div>
                                <span class="text-[11px] text-zinc-500 block">
                                    Por: {{ $claim->product->user->name }}
                                </span>
                                @if($claim->product_item_id)
                                    <span class="px-2 py-0.5 rounded-full bg-zinc-100 text-zinc-700 text-[10px] font-bold inline-block mt-0.5">
                                        Ítem: {{ $claim->productItem?->title ?? 'Específico' }}
                                    </span>
                                @else
                                    <span class="text-[10px] text-zinc-400 italic">Toda la librería</span>
                                @endif
                            </td>
                            <td>
                                <span class="px-2 py-1 rounded-full bg-zinc-100 text-zinc-800 font-bold text-[10px]">
                                    {{ $claim->infringement_type }}
                                </span>
                            </td>
                            <td>
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase border {{ $claim->status_badge['bg'] }}">
                                    {{ $claim->status_badge['label'] }}
                                </span>
                            </td>
                            <td class="text-zinc-500 whitespace-nowrap text-[11px]">
                                {{ $claim->created_at->format('d/m/Y H:i') }}
                            </td>
                            <td class="text-right">
                                <a href="{{ route('admin.copyright.show', $claim) }}" class="px-4 py-1.5 rounded-full bg-zinc-950 hover:bg-black text-white font-bold text-xs transition-colors">
                                    Moderar Caso →
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-12 text-zinc-400 text-xs">
                                No hay reclamaciones de derechos registradas en este estado.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $claims->links() }}
        </div>
    </div>

</div>
@endsection
