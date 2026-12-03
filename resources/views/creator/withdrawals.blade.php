@extends('layouts.creator')

@section('content')
@php
    $effectiveMin = max(0.01, (float) $minWithdrawalAmount);
    $canWithdraw = $earningsBalance >= $effectiveMin;
    $defaultAmount = old('amount', $canWithdraw ? number_format($earningsBalance, 2, '.', '') : number_format($effectiveMin, 2, '.', ''));
@endphp

<div
    x-data="{
        method: '{{ old('method', 'paypal') }}',
        amount: {{ json_encode((float) $defaultAmount) }},
        maxBalance: {{ json_encode((float) $earningsBalance) }},
        minWithdrawal: {{ json_encode((float) $effectiveMin) }},
        setAmount(val) {
            const parsed = Math.min(this.maxBalance, parseFloat(val) || 0);
            this.amount = parseFloat(parsed.toFixed(2));
        }
    }"
    class="space-y-8"
>
    <!-- Encabezado -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="w-2.5 h-2.5 rounded-full bg-[#8be836]"></span>
                <span class="text-xs font-black uppercase tracking-wider text-zinc-400">{{ __('Pagos a Creadores') }}</span>
            </div>
            <h1 class="text-3xl font-black text-zinc-950 tracking-tight">{{ __('Retirar Dinero') }}</h1>
            <p class="text-xs text-zinc-500 mt-1">{{ __('Solicita el retiro de tus ganancias acumuladas hacia PayPal o transferencia bancaria.') }}</p>
        </div>

        <a href="{{ route('creator.sales') }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full bg-white border border-zinc-200 text-zinc-700 hover:text-zinc-950 text-xs font-bold transition-colors self-start sm:self-auto">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
            <span>{{ __('Volver a Ventas') }}</span>
        </a>
    </div>

    <!-- Tarjetas Resumen de Saldo y Regla de Mínimo -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <!-- Saldo Disponible para Retiro -->
        <div class="rounded-[28px] p-6 bg-zinc-950 text-white border border-zinc-800 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-zinc-400 uppercase tracking-wider">{{ __('Ganancias Disponibles') }}</span>
                <span class="p-2 rounded-xl bg-[#8be836]/20 text-[#8be836] inline-flex"><i data-lucide="wallet" class="w-4 h-4"></i></span>
            </div>
            <div class="text-3xl font-black text-white">${{ number_format($earningsBalance, 2) }}</div>
            <div class="text-[11px] text-zinc-400">
                {{ __('Mínimo de retiro actual:') }} <strong class="text-[#8be836]">${{ number_format($minWithdrawalAmount, 2) }}</strong>
            </div>
        </div>

        <!-- En Revisión / Pendientes -->
        <div class="rounded-[28px] p-6 bg-white border border-zinc-200/80 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-zinc-400 uppercase tracking-wider">{{ __('En Revisión') }}</span>
                <span class="p-2 rounded-xl bg-amber-50 text-amber-600 inline-flex"><i data-lucide="clock" class="w-4 h-4"></i></span>
            </div>
            <div class="text-3xl font-black text-zinc-950">${{ number_format($stats['pending_amount'], 2) }}</div>
            <div class="text-[11px] text-zinc-500 font-semibold">
                {{ $stats['pending_count'] }} {{ $stats['pending_count'] === 1 ? __('solicitud pendiente') : __('solicitudes pendientes') }}
            </div>
        </div>

        <!-- Total Retirado y Pagado -->
        <div class="rounded-[28px] p-6 bg-white border border-zinc-200/80 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-zinc-400 uppercase tracking-wider">{{ __('Total Retirado') }}</span>
                <span class="p-2 rounded-xl bg-emerald-50 text-emerald-600 inline-flex"><i data-lucide="banknote" class="w-4 h-4"></i></span>
            </div>
            <div class="text-3xl font-black text-zinc-950">${{ number_format($stats['approved_amount'], 2) }}</div>
            <div class="text-[11px] text-zinc-500 font-semibold">
                {{ $stats['approved_count'] }} {{ $stats['approved_count'] === 1 ? __('pago completado') : __('pagos completados') }}
            </div>
        </div>
    </div>

    <!-- Formulario de Nueva Solicitud de Retiro -->
    <div class="bg-white rounded-[32px] p-6 md:p-8 border border-zinc-200/80 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-zinc-100">
            <div>
                <h2 class="text-lg font-black text-zinc-950 flex items-center gap-2">
                    <i data-lucide="send" class="w-4 h-4 text-zinc-700"></i>
                    <span>{{ __('Solicitar Retiro de Fondos') }}</span>
                </h2>
                <p class="text-xs text-zinc-500 mt-0.5">
                    {{ __('El monto solicitado se reserva automáticamente hasta que un administrador procese el pago.') }}
                </p>
            </div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-zinc-100 text-zinc-800 text-xs font-bold self-start sm:self-auto">
                <i data-lucide="shield-check" class="w-3.5 h-3.5 text-emerald-600"></i>
                <span>{{ __('Mínimo:') }} ${{ number_format($minWithdrawalAmount, 2) }} USD</span>
            </span>
        </div>

        @if(!$canWithdraw)
            <div class="p-5 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 flex items-start gap-3">
                <i data-lucide="info" class="w-5 h-5 text-amber-600 flex-shrink-0 mt-0.5"></i>
                <div class="space-y-1 text-xs">
                    <p class="font-black">Aún no alcanzas el mínimo de retiro (${{ number_format($minWithdrawalAmount, 2) }})</p>
                    <p class="text-amber-800">
                        Actualmente tienes <strong>${{ number_format($earningsBalance, 2) }}</strong> en ganancias disponibles.
                        Te faltan <strong>${{ number_format(max(0, $effectiveMin - $earningsBalance), 2) }}</strong> para poder solicitar un retiro en efectivo.
                        Mientras tanto, puedes seguir publicando librerías o convertir tus ganancias a créditos desde el panel de ventas.
                    </p>
                </div>
            </div>
        @endif

        <form action="{{ route('creator.withdrawals.store') }}" method="POST" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <!-- Monto -->
                <div>
                    <label for="withdrawal_amount" class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">
                        Monto a Retirar ($ USD) *
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-4 flex items-center text-zinc-400 font-black text-base">$</span>
                        <input
                            id="withdrawal_amount"
                            type="number"
                            name="amount"
                            step="0.01"
                            min="{{ number_format($effectiveMin, 2, '.', '') }}"
                            max="{{ number_format($earningsBalance, 2, '.', '') }}"
                            x-model.number="amount"
                            required
                            @if(!$canWithdraw) disabled @endif
                            class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-3 pl-9 pr-4 text-base font-black text-zinc-950 focus:outline-none focus:ring-2 focus:ring-[#8be836] disabled:opacity-60"
                        >
                    </div>
                    <div class="flex items-center justify-between gap-2 mt-2 flex-wrap">
                        <span class="text-[11px] text-zinc-400">
                            Mínimo: ${{ number_format($effectiveMin, 2) }} • Disponible: ${{ number_format($earningsBalance, 2) }}
                        </span>
                        @if($canWithdraw)
                            <div class="flex items-center gap-1.5">
                                <button type="button" @click="setAmount(minWithdrawal)" class="px-2.5 py-0.5 rounded-full bg-zinc-100 hover:bg-zinc-200 text-zinc-700 text-[10px] font-bold cursor-pointer">
                                    Mínimo
                                </button>
                                <button type="button" @click="setAmount(maxBalance)" class="px-2.5 py-0.5 rounded-full bg-[#8be836]/25 hover:bg-[#8be836]/40 text-zinc-950 text-[10px] font-black cursor-pointer">
                                    Todo (${{ number_format($earningsBalance, 2) }})
                                </button>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Método de Pago -->
                <div>
                    <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">
                        Método de Retiro *
                    </label>
                    <div class="grid grid-cols-2 gap-2.5">
                        <label
                            :class="method === 'paypal' ? 'border-zinc-950 bg-zinc-950 text-white' : 'border-zinc-200 bg-zinc-50 text-zinc-700 hover:border-zinc-300'"
                            class="flex items-center justify-center gap-2 py-3 px-4 rounded-2xl border font-bold text-xs cursor-pointer transition-all"
                        >
                            <input type="radio" name="method" value="paypal" x-model="method" class="hidden">
                            <i data-lucide="wallet" class="w-4 h-4"></i>
                            <span>PayPal</span>
                        </label>
                        <label
                            :class="method === 'bank_transfer' ? 'border-zinc-950 bg-zinc-950 text-white' : 'border-zinc-200 bg-zinc-50 text-zinc-700 hover:border-zinc-300'"
                            class="flex items-center justify-center gap-2 py-3 px-4 rounded-2xl border font-bold text-xs cursor-pointer transition-all"
                        >
                            <input type="radio" name="method" value="bank_transfer" x-model="method" class="hidden">
                            <i data-lucide="landmark" class="w-4 h-4"></i>
                            <span>Transferencia</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <!-- Destino -->
                <div>
                    <label for="payout_destination" class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">
                        <span x-show="method === 'paypal'">Correo de tu Cuenta PayPal *</span>
                        <span x-show="method === 'bank_transfer'" style="display: none;">Datos de Cuenta Bancaria (Banco, Titular, IBAN / Cuenta) *</span>
                    </label>
                    <input
                        id="payout_destination"
                        :type="method === 'paypal' ? 'email' : 'text'"
                        name="payout_destination"
                        value="{{ old('payout_destination', auth()->user()->email) }}"
                        :placeholder="method === 'paypal' ? 'tu-correo@paypal.com' : 'Banco, Titular, N° de cuenta / IBAN / SWIFT'"
                        required
                        @if(!$canWithdraw) disabled @endif
                        class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-3 px-4 text-xs font-semibold text-zinc-900 focus:outline-none focus:ring-2 focus:ring-[#8be836] disabled:opacity-60"
                    >
                </div>

                <!-- Notas -->
                <div>
                    <label for="withdrawal_notes" class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">
                        Notas Adicionales (Opcional)
                    </label>
                    <input
                        id="withdrawal_notes"
                        type="text"
                        name="notes"
                        value="{{ old('notes') }}"
                        placeholder="Instrucciones o referencia opcional para el equipo de pagos..."
                        @if(!$canWithdraw) disabled @endif
                        class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-3 px-4 text-xs font-medium text-zinc-900 focus:outline-none focus:ring-2 focus:ring-[#8be836] disabled:opacity-60"
                    >
                </div>
            </div>

            <div class="flex items-center justify-end pt-2">
                <button
                    type="submit"
                    @if(!$canWithdraw) disabled @endif
                    class="px-7 py-3 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs transition-all inline-flex items-center gap-2 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <i data-lucide="banknote" class="w-4 h-4"></i>
                    <span>Solicitar Retiro</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Historial de Solicitudes de Retiro -->
    <div class="bg-white rounded-[32px] p-6 md:p-8 border border-zinc-200/80 space-y-5">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-lg font-black text-zinc-950">Historial de Retiros</h2>
                <p class="text-xs text-zinc-500">Seguimiento en tiempo real del estado de cada solicitud.</p>
            </div>
            <span class="px-3 py-1 rounded-full bg-zinc-100 text-zinc-700 text-xs font-bold">
                {{ $withdrawals->total() }} {{ $withdrawals->total() === 1 ? 'solicitud' : 'solicitudes' }}
            </span>
        </div>

        @if($withdrawals->count() > 0)
            <div class="overflow-x-auto">
                <table class="table w-full text-xs">
                    <thead>
                        <tr class="text-zinc-400 border-b border-zinc-100 uppercase tracking-wider text-[10px]">
                            <th>Referencia</th>
                            <th>Fecha</th>
                            <th>Método / Destino</th>
                            <th>Monto</th>
                            <th>Estado</th>
                            <th>Notas Admin</th>
                            <th class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @foreach($withdrawals as $wd)
                            <tr class="hover:bg-zinc-50/60">
                                <td class="font-mono font-bold text-zinc-800">{{ $wd->reference_id }}</td>
                                <td class="text-zinc-500 whitespace-nowrap">{{ $wd->created_at->format('d/m/Y H:i') }}</td>
                                <td>
                                    <div class="font-bold text-zinc-900">{{ $wd->method_label }}</div>
                                    <div class="text-[11px] text-zinc-500 truncate max-w-[220px]">{{ $wd->payout_destination }}</div>
                                </td>
                                <td class="font-black text-sm text-zinc-950">${{ number_format($wd->amount, 2) }}</td>
                                <td>
                                    <span class="inline-flex px-2.5 py-1 rounded-full text-[10px] font-black uppercase border {{ $wd->status_badge['classes'] }}">
                                        {{ $wd->status_badge['label'] }}
                                    </span>
                                    @if($wd->payout_batch_id)
                                        <div class="text-[10px] font-mono text-sky-700 mt-1">
                                            PayPal: {{ $wd->payout_status ?: 'PENDING' }} ({{ $wd->payout_batch_id }})
                                        </div>
                                    @endif
                                </td>
                                <td class="text-[11px] text-zinc-500 max-w-[220px]">
                                    {{ $wd->admin_notes ?: '—' }}
                                </td>
                                <td class="text-right">
                                    @if($wd->isPending())
                                        <form action="{{ route('creator.withdrawals.cancel', $wd) }}" method="POST" onsubmit="return confirm('¿Deseas cancelar esta solicitud? Los fondos regresarán de inmediato a tus ganancias.');" class="inline">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 rounded-full bg-zinc-100 hover:bg-red-50 text-zinc-700 hover:text-red-600 font-bold text-[11px] transition-colors cursor-pointer">
                                                Cancelar
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-[11px] text-zinc-400">
                                            {{ $wd->processed_at ? $wd->processed_at->format('d/m/Y') : '—' }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="pt-2">
                {{ $withdrawals->links() }}
            </div>
        @else
            <div class="text-center py-12 space-y-2">
                <div class="w-12 h-12 rounded-2xl bg-zinc-100 text-zinc-400 flex items-center justify-center mx-auto">
                    <i data-lucide="banknote" class="w-6 h-6"></i>
                </div>
                <p class="text-sm font-bold text-zinc-700">Aún no has realizado solicitudes de retiro</p>
                <p class="text-xs text-zinc-400">Cuando acumules al menos ${{ number_format($minWithdrawalAmount, 2) }} en ganancias, podrás retirar tu dinero aquí.</p>
            </div>
        @endif
    </div>
</div>
@endsection
