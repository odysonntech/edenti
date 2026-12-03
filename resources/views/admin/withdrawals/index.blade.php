@extends('layouts.admin')

@section('content')
<div
    x-data="{
        minAmount: {{ json_encode((float) old('min_withdrawal_amount', $minWithdrawalAmount)) }},
        actionModalOpen: false,
        actionType: 'approve', // 'approve' | 'reject'
        actionMethod: 'paypal',
        payoutMode: '{{ $paypalConfigured ? 'paypal_api' : 'manual' }}',
        paypalConfigured: {{ $paypalConfigured ? 'true' : 'false' }},
        actionUrl: '',
        actionRef: '',
        actionUser: '',
        actionAmount: '',
        actionDest: '',
        adminNotes: '',
        openAction(type, method, url, ref, user, amount, dest) {
            this.actionType = type;
            this.actionMethod = method;
            this.payoutMode = (method === 'paypal' && this.paypalConfigured) ? 'paypal_api' : 'manual';
            this.actionUrl = url;
            this.actionRef = ref;
            this.actionUser = user;
            this.actionAmount = amount;
            this.actionDest = dest;
            this.adminNotes = '';
            this.actionModalOpen = true;
        }
    }"
    class="space-y-6"
>
    <!-- Encabezado -->
    <div class="bg-white rounded-[32px] p-6 md:p-8 border border-zinc-200/80 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="inline-block px-3 py-1 rounded-full bg-zinc-900 text-white text-[10px] font-black uppercase tracking-wider">
                    {{ __('Panel Admin') }}
                </span>
                <span class="text-xs text-zinc-400 font-bold">• {{ __('Gestión de Pagos a Creadores') }}</span>
            </div>
            <h1 class="text-2xl md:text-3xl font-black text-zinc-950 tracking-tight">{{ __('Retiros de Dinero') }}</h1>
            <p class="text-xs text-zinc-500 mt-1">{{ __('Aprueba pagos solicitados por creadores, rechaza solicitudes con reembolso automático y configura el monto mínimo de retiro.') }}</p>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            @if($paypalConfigured)
                <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full {{ $paypalMode === 'live' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-sky-50 text-sky-800 border-sky-200' }} border text-xs font-black">
                    <span class="w-2 h-2 rounded-full {{ $paypalMode === 'live' ? 'bg-emerald-500' : 'bg-sky-500' }}"></span>
                    <span>PayPal Payouts: {{ strtoupper($paypalMode) }}</span>
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-xs font-bold">
                    <i data-lucide="alert-triangle" class="w-3.5 h-3.5"></i>
                    <span>PayPal API sin configurar</span>
                </span>
            @endif
            <a href="{{ route('admin.index') }}" class="px-4 py-2.5 rounded-full bg-zinc-100 hover:bg-zinc-200 text-zinc-800 text-xs font-bold inline-flex items-center gap-1.5">
                <i data-lucide="bar-chart-3" class="w-3.5 h-3.5"></i>
                <span>Ver Dashboard Financiero</span>
            </a>
        </div>
    </div>

    <!-- Configuración del Monto Mínimo de Retiro -->
    <div class="bg-zinc-950 text-white rounded-[32px] p-6 md:p-7 border border-zinc-800">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-1.5 max-w-xl">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#8be836]/20 text-[#8be836] text-[10px] font-black uppercase tracking-wider border border-[#8be836]/30">
                    <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i>
                    <span>Regla Global de Retiro</span>
                </span>
                <h2 class="text-lg font-black text-white">Monto Mínimo para Retirar Dinero</h2>
                <p class="text-xs text-zinc-400">
                    Los creadores solo podrán solicitar un retiro cuando sus ganancias disponibles sean iguales o superiores a este valor.
                    Actual: <strong class="text-[#8be836]">${{ number_format($minWithdrawalAmount, 2) }} USD</strong>.
                </p>
            </div>

            <form action="{{ route('admin.settings.min-withdrawal.update') }}" method="POST" class="space-y-2.5 w-full lg:w-auto">
                @csrf
                @method('PUT')

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                    <div class="relative sm:w-44">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-zinc-400 font-black text-sm">$</span>
                        <input
                            type="number"
                            name="min_withdrawal_amount"
                            step="0.01"
                            min="0"
                            max="100000"
                            required
                            x-model.number="minAmount"
                            class="w-full bg-zinc-900 border border-zinc-700 rounded-full py-2.5 pl-8 pr-4 text-sm font-black text-white focus:outline-none focus:ring-2 focus:ring-[#8be836]"
                        >
                    </div>
                    <button
                        type="submit"
                        class="px-5 py-2.5 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs transition-all cursor-pointer whitespace-nowrap"
                    >
                        Guardar Mínimo
                    </button>
                </div>

                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="text-[10px] text-zinc-500 font-bold uppercase">Rápido:</span>
                    @foreach([5, 10, 20, 50, 100] as $preset)
                        <button
                            type="button"
                            @click="minAmount = {{ $preset }}"
                            :class="parseFloat(minAmount) === {{ $preset }} ? 'bg-[#8be836] text-zinc-950 border-[#8be836]' : 'bg-zinc-900 text-zinc-300 border-zinc-700 hover:border-zinc-500'"
                            class="px-2.5 py-0.5 rounded-full text-[11px] font-black border transition-colors cursor-pointer"
                        >
                            ${{ $preset }}
                        </button>
                    @endforeach
                </div>
            </form>
        </div>
    </div>

    <!-- Estadísticas y Filtros Rápidos -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <a href="{{ route('admin.withdrawals.index', ['status' => 'pending']) }}" class="p-4 rounded-2xl border {{ $status === 'pending' ? 'border-amber-500 bg-amber-500 text-white' : 'border-zinc-200/80 bg-white text-zinc-900' }} transition-all">
            <span class="text-[10px] font-bold uppercase tracking-wider block opacity-70">Pendientes</span>
            <span class="text-2xl font-black block">{{ $stats['pending_count'] }}</span>
            <span class="text-[11px] font-bold opacity-80">${{ number_format($stats['pending_amount'], 2) }} por pagar</span>
        </a>

        <a href="{{ route('admin.withdrawals.index', ['status' => 'approved']) }}" class="p-4 rounded-2xl border {{ $status === 'approved' ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-zinc-200/80 bg-white text-emerald-800' }} transition-all">
            <span class="text-[10px] font-bold uppercase tracking-wider block opacity-70">Pagados / Aprobados</span>
            <span class="text-2xl font-black block">{{ $stats['approved_count'] }}</span>
            <span class="text-[11px] font-bold opacity-80">${{ number_format($stats['approved_amount'], 2) }} liquidados</span>
        </a>

        <a href="{{ route('admin.withdrawals.index', ['status' => 'rejected']) }}" class="p-4 rounded-2xl border {{ $status === 'rejected' ? 'border-red-600 bg-red-600 text-white' : 'border-zinc-200/80 bg-white text-red-700' }} transition-all">
            <span class="text-[10px] font-bold uppercase tracking-wider block opacity-70">Rechazados</span>
            <span class="text-2xl font-black block">{{ $stats['rejected_count'] }}</span>
            <span class="text-[11px] font-bold opacity-80">Reembolsados a ganancias</span>
        </a>

        <a href="{{ route('admin.withdrawals.index', ['status' => 'all']) }}" class="p-4 rounded-2xl border {{ !$status || $status === 'all' ? 'border-zinc-950 bg-zinc-950 text-white' : 'border-zinc-200/80 bg-white text-zinc-900' }} transition-all">
            <span class="text-[10px] font-bold uppercase tracking-wider block opacity-70">Ver Todas</span>
            <span class="text-2xl font-black block">{{ $withdrawals->total() }}</span>
            <span class="text-[11px] font-bold opacity-80">Mín. actual: ${{ number_format($minWithdrawalAmount, 2) }}</span>
        </a>
    </div>

    <!-- Buscador -->
    <div class="bg-white rounded-[28px] p-4 border border-zinc-200/80">
        <form method="GET" action="{{ route('admin.withdrawals.index') }}" class="flex flex-wrap items-center gap-3">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="flex-1 min-w-[200px]">
                <input
                    type="text"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Buscar por referencia (WD-...), creador, correo o destino..."
                    class="w-full bg-zinc-50 border border-zinc-200 rounded-xl px-3.5 py-2 text-xs font-semibold focus:outline-none focus:ring-1 focus:ring-[#8be836]"
                >
            </div>
            <button type="submit" class="px-5 py-2 bg-zinc-900 hover:bg-black text-white text-xs font-bold rounded-xl cursor-pointer">
                Buscar
            </button>
            @if($search || ($status && $status !== 'all'))
                <a href="{{ route('admin.withdrawals.index') }}" class="text-xs font-bold text-zinc-500 hover:text-zinc-900">
                    Limpiar
                </a>
            @endif
        </form>
    </div>

    <!-- Tabla de Solicitudes -->
    <div class="bg-white rounded-[32px] p-6 border border-zinc-200/80 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table w-full text-xs">
                <thead>
                    <tr class="text-zinc-400 border-b border-zinc-100 uppercase tracking-wider text-[10px]">
                        <th>Referencia</th>
                        <th>Creador</th>
                        <th>Método & Destino</th>
                        <th>Monto</th>
                        <th>Estado</th>
                        <th>Fecha</th>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse($withdrawals as $wd)
                        <tr class="hover:bg-zinc-50/60">
                            <td class="font-mono font-bold text-zinc-800">{{ $wd->reference_id }}</td>
                            <td>
                                @if($wd->user)
                                    <a href="{{ route('admin.users.show', $wd->user) }}" class="font-extrabold text-zinc-950 hover:underline block">
                                        {{ $wd->user->name }}
                                    </a>
                                    <span class="text-[10px] text-zinc-400">{{ $wd->user->email }}</span>
                                @else
                                    <span class="text-zinc-400">Usuario eliminado</span>
                                @endif
                            </td>
                            <td>
                                <span class="px-2 py-0.5 rounded-full bg-zinc-100 font-bold text-zinc-700 text-[10px] inline-block mb-0.5">
                                    {{ $wd->method_label }}
                                </span>
                                <div class="text-[11px] font-semibold text-zinc-800 break-all max-w-[240px]">{{ $wd->payout_destination }}</div>
                                @if($wd->notes)
                                    <div class="text-[10px] text-zinc-400 mt-0.5">Nota: {{ $wd->notes }}</div>
                                @endif
                            </td>
                            <td class="font-black text-sm text-zinc-950">${{ number_format($wd->amount, 2) }}</td>
                            <td>
                                <span class="inline-flex px-2.5 py-1 rounded-full text-[10px] font-black uppercase border {{ $wd->status_badge['classes'] }}">
                                    {{ $wd->status_badge['label'] }}
                                </span>
                                @if($wd->payout_batch_id)
                                    <div class="mt-1.5 flex items-center gap-1.5 flex-wrap">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-sky-50 text-sky-800 border border-sky-200 text-[10px] font-bold font-mono" title="PayPal Batch ID">
                                            PayPal: {{ $wd->payout_status ?: 'PENDING' }}
                                        </span>
                                        <form action="{{ route('admin.withdrawals.sync-paypal', $wd) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="p-1 rounded-full bg-zinc-100 hover:bg-zinc-200 text-zinc-600 hover:text-zinc-950 inline-flex items-center cursor-pointer" title="Consultar estado actual en PayPal">
                                                <i data-lucide="refresh-cw" class="w-3 h-3"></i>
                                            </button>
                                        </form>
                                    </div>
                                    <div class="text-[10px] font-mono text-zinc-400 truncate max-w-[180px]" title="{{ $wd->payout_batch_id }}">
                                        Batch: {{ $wd->payout_batch_id }}
                                    </div>
                                @endif
                                @if($wd->admin_notes)
                                    <div class="text-[10px] text-zinc-500 mt-1 max-w-[180px]">{{ $wd->admin_notes }}</div>
                                @endif
                            </td>
                            <td class="text-zinc-500 whitespace-nowrap">
                                <div>{{ $wd->created_at->format('d/m/Y H:i') }}</div>
                                @if($wd->processor)
                                    <div class="text-[10px] text-zinc-400">Por: {{ $wd->processor->name }}</div>
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap space-x-1">
                                @if($wd->isPending())
                                    <button
                                        type="button"
                                        @click="openAction('approve', {{ Js::from($wd->method) }}, '{{ route('admin.withdrawals.approve', $wd) }}', {{ Js::from($wd->reference_id) }}, {{ Js::from($wd->user->name ?? 'Creador') }}, '{{ number_format($wd->amount, 2) }}', {{ Js::from($wd->payout_destination) }})"
                                        class="px-3 py-1.5 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-[11px] cursor-pointer"
                                    >
                                        {{ $wd->isPayPal() && $paypalConfigured ? 'Enviar por PayPal' : 'Aprobar Pago' }}
                                    </button>
                                    <button
                                        type="button"
                                        @click="openAction('reject', {{ Js::from($wd->method) }}, '{{ route('admin.withdrawals.reject', $wd) }}', {{ Js::from($wd->reference_id) }}, {{ Js::from($wd->user->name ?? 'Creador') }}, '{{ number_format($wd->amount, 2) }}', {{ Js::from($wd->payout_destination) }})"
                                        class="px-3 py-1.5 rounded-full bg-red-50 hover:bg-red-100 text-red-700 font-bold text-[11px] border border-red-200 cursor-pointer"
                                    >
                                        Rechazar
                                    </button>
                                @else
                                    <span class="text-[11px] text-zinc-400">Procesado</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-12 text-zinc-400">
                                No hay solicitudes de retiro registradas con estos filtros.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $withdrawals->links() }}
        </div>
    </div>

    <!-- Modal Aprobar / Rechazar Retiro -->
    <div
        x-show="actionModalOpen"
        x-cloak
        @keydown.escape.window="actionModalOpen = false"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/65 backdrop-blur-sm"
        style="display: none;"
    >
        <div
            @click.away="actionModalOpen = false"
            class="bg-white rounded-[32px] p-6 md:p-8 max-w-md w-full border border-zinc-200 text-zinc-900 space-y-5"
        >
            <div class="flex items-center justify-between">
                <span
                    :class="actionType === 'approve' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700'"
                    class="px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-wider"
                    x-text="actionType === 'approve' ? 'Aprobar y Marcar Pagado' : 'Rechazar y Reembolsar'"
                ></span>
                <button type="button" @click="actionModalOpen = false" class="text-zinc-400 hover:text-zinc-900 p-1 cursor-pointer" aria-label="Cerrar">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200 text-xs space-y-1">
                <div class="font-mono font-bold text-zinc-500" x-text="'Ref: ' + actionRef"></div>
                <div class="font-black text-base text-zinc-950" x-text="'$' + actionAmount + ' USD → ' + actionUser"></div>
                <div class="text-zinc-600 break-all" x-text="'Destino: ' + actionDest"></div>
            </div>

            <form :action="actionUrl" method="POST" class="space-y-4">
                @csrf

                <!-- Selector de modo para retiros vía PayPal -->
                <template x-if="actionType === 'approve' && actionMethod === 'paypal'">
                    <div class="space-y-2">
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-zinc-500">Modo de procesamiento</label>
                        <label
                            :class="payoutMode === 'paypal_api' ? 'border-zinc-950 bg-zinc-950 text-white' : 'border-zinc-200 bg-zinc-50 text-zinc-700'"
                            class="flex items-start gap-2.5 p-3 rounded-2xl border cursor-pointer transition-all"
                        >
                            <input type="radio" name="payout_mode" value="paypal_api" x-model="payoutMode" :disabled="!paypalConfigured" class="mt-0.5">
                            <div class="text-xs">
                                <div class="font-black">Enviar dinero automáticamente vía PayPal Payouts ({{ strtoupper($paypalMode) }})</div>
                                <div class="text-[11px] opacity-80">Transfiere el monto directamente a la cuenta PayPal del creador usando la API.</div>
                            </div>
                        </label>
                        <label
                            :class="payoutMode === 'manual' ? 'border-zinc-950 bg-zinc-950 text-white' : 'border-zinc-200 bg-zinc-50 text-zinc-700'"
                            class="flex items-start gap-2.5 p-3 rounded-2xl border cursor-pointer transition-all"
                        >
                            <input type="radio" name="payout_mode" value="manual" x-model="payoutMode" class="mt-0.5">
                            <div class="text-xs">
                                <div class="font-black">Marcar como pagado manualmente</div>
                                <div class="text-[11px] opacity-80">Úsalo solo si ya enviaste el pago por fuera de la plataforma.</div>
                            </div>
                        </label>
                    </div>
                </template>

                <div>
                    <label class="block text-xs font-bold text-zinc-700 mb-1">
                        <span x-show="actionType === 'approve'">Referencia / Nota para el pago (Opcional)</span>
                        <span x-show="actionType === 'reject'">Motivo del rechazo * (Los fondos volverán al creador)</span>
                    </label>
                    <textarea
                        name="admin_notes"
                        x-model="adminNotes"
                        :required="actionType === 'reject'"
                        rows="3"
                        :placeholder="actionType === 'approve' ? 'Ej. Nota enviada al creador o comprobante bancario...' : 'Explica por qué se rechaza el retiro (ej. datos bancarios incompletos)...'"
                        class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl p-3 text-xs focus:outline-none focus:ring-2 focus:ring-[#8be836]"
                    ></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" @click="actionModalOpen = false" class="px-4 py-2 rounded-full text-xs font-bold text-zinc-500 hover:bg-zinc-100 cursor-pointer">
                        Cancelar
                    </button>
                    <button
                        type="submit"
                        :class="actionType === 'approve' ? 'bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950' : 'bg-red-600 hover:bg-red-700 text-white'"
                        class="px-5 py-2.5 rounded-full font-black text-xs cursor-pointer"
                        x-text="actionType === 'approve' ? (actionMethod === 'paypal' && payoutMode === 'paypal_api' ? 'Enviar $' + actionAmount + ' por PayPal' : 'Confirmar Pago Manual') : 'Rechazar y Reembolsar'"
                    ></button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
