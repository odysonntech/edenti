@extends('layouts.edenti')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <!-- Tarjeta Principal de Balance -->
    <div class="relative overflow-hidden rounded-[32px] p-8 md:p-10 border border-zinc-200/90 bg-gradient-to-br from-zinc-900 to-zinc-950 text-white">
        <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-6 relative z-10">
            <div>
                <span class="inline-block px-3.5 py-1 rounded-full bg-white/10 text-xs font-bold uppercase tracking-wider text-[#8be836] mb-3">
                    {{ __('Mis Créditos edenti') }}
                </span>
                <div class="text-sm font-semibold text-zinc-400">{{ __('Créditos Disponibles') }}</div>
                <div class="text-5xl md:text-6xl font-black text-white mt-1 tracking-tight">
                    ${{ number_format($wallet->balance, 2) }}
                </div>
                <p class="text-xs text-zinc-400 mt-2">
                    {{ __('Usa tus créditos para adquirir librerías e ítems al instante sin pagar comisiones por cada compra.') }}
                </p>
            </div>

            <div class="flex flex-col sm:flex-row gap-3 w-full md:w-auto">
                <a href="#recargar" class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-sm transition-all">
                    {{ __('+ Recargar Créditos') }}
                </a>
                <a href="{{ route('library.index') }}" class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-full bg-white/10 hover:bg-white/20 text-white font-bold text-sm transition-all">
                    {{ __('Mis Compras') }}
                </a>
            </div>
        </div>
    </div>

    <!-- Recargar desde Ganancias de Creador (si dispone de saldo) -->
    @if((float)($wallet->earnings_balance ?? 0) > 0)
        <div class="bg-gradient-to-r from-zinc-900 to-zinc-950 text-white rounded-3xl p-6 md:p-8 border border-zinc-800 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
            <div class="space-y-1.5">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#8be836] animate-pulse"></span>
                    <span class="text-xs font-black uppercase tracking-wider text-[#8be836]">Ganancias de Creador Disponibles</span>
                </div>
                <h3 class="text-xl font-black text-white">Tienes ${{ number_format($wallet->earnings_balance, 2) }} acumulados por ventas</h3>
                <p class="text-xs text-zinc-400 max-w-xl leading-relaxed">
                    Tus ventas están separadas de tus créditos. Puedes transferir cualquier monto a tus créditos de comprador al instante y sin comisión para adquirir otros recursos en edenti.
                </p>
            </div>

            <form action="{{ route('wallet.convert-earnings') }}" method="POST" class="flex items-center gap-2 w-full md:w-auto" x-data="{ transferAmt: {{ min(20, (float)$wallet->earnings_balance) }} }">
                @csrf
                <div class="relative w-32">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-zinc-400 font-bold text-xs">$</span>
                    <input 
                        type="number" 
                        step="0.01" 
                        min="0.50" 
                        max="{{ $wallet->earnings_balance }}" 
                        name="amount" 
                        x-model="transferAmt"
                        required 
                        class="w-full bg-zinc-800 border border-zinc-700 rounded-full py-2.5 pl-6 pr-3 text-xs font-black text-white focus:outline-none focus:ring-2 focus:ring-[#8be836]"
                    >
                </div>
                <button type="submit" class="px-5 py-2.5 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs transition-all whitespace-nowrap">
                    Recargar a Créditos
                </button>
            </form>
        </div>
    @endif

    <!-- Sección de Recarga -->
    <div id="recargar" class="bg-white rounded-3xl p-6 md:p-8 border border-zinc-200/80 ">
        <h2 class="text-xl font-black text-zinc-900 tracking-tight mb-2">Recargar Créditos</h2>
        <p class="text-xs text-zinc-500 mb-6">Elige un monto predeterminado o ingresa la cantidad que deseas añadir a tu cuenta de créditos.</p>

        <div x-data="{ 
            selectedAmount: 20, 
            customAmount: '',
            get finalAmount() {
                return this.customAmount ? parseFloat(this.customAmount) : this.selectedAmount;
            }
        }" class="space-y-6">

            <!-- Botones de Selección Rápida ($10, $20, $50, $100) -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <button 
                    type="button" 
                    @click="selectedAmount = 10; customAmount = ''" 
                    :class="selectedAmount === 10 && !customAmount ? 'border-2 border-[#8be836] bg-[#8be836]/10 text-zinc-950 font-black' : 'border border-zinc-200 bg-zinc-50 text-zinc-700 font-bold'"
                    class="py-3 px-4 rounded-2xl text-center text-lg transition-all"
                >
                    $10.00
                </button>
                <button 
                    type="button" 
                    @click="selectedAmount = 20; customAmount = ''" 
                    :class="selectedAmount === 20 && !customAmount ? 'border-2 border-[#8be836] bg-[#8be836]/10 text-zinc-950 font-black' : 'border border-zinc-200 bg-zinc-50 text-zinc-700 font-bold'"
                    class="py-3 px-4 rounded-2xl text-center text-lg transition-all"
                >
                    $20.00 <span class="block text-[10px] text-emerald-700 font-semibold">(Popular)</span>
                </button>
                <button 
                    type="button" 
                    @click="selectedAmount = 50; customAmount = ''" 
                    :class="selectedAmount === 50 && !customAmount ? 'border-2 border-[#8be836] bg-[#8be836]/10 text-zinc-950 font-black' : 'border border-zinc-200 bg-zinc-50 text-zinc-700 font-bold'"
                    class="py-3 px-4 rounded-2xl text-center text-lg transition-all"
                >
                    $50.00
                </button>
                <button 
                    type="button" 
                    @click="selectedAmount = 100; customAmount = ''" 
                    :class="selectedAmount === 100 && !customAmount ? 'border-2 border-[#8be836] bg-[#8be836]/10 text-zinc-950 font-black' : 'border border-zinc-200 bg-zinc-50 text-zinc-700 font-bold'"
                    class="py-3 px-4 rounded-2xl text-center text-lg transition-all"
                >
                    $100.00
                </button>
            </div>

            <!-- Campo de Monto Personalizado -->
            <div>
                <label class="block text-xs font-bold text-zinc-700 mb-1">O escribe otro monto en dólares ($):</label>
                <div class="relative max-w-xs">
                    <span class="absolute inset-y-0 left-0 pl-4 flex items-center font-bold text-zinc-400">$</span>
                    <input 
                        type="number" 
                        min="1" 
                        step="1" 
                        x-model="customAmount" 
                        placeholder="Ej. 30" 
                        class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-2.5 pl-8 pr-4 text-sm font-bold focus:outline-none focus:ring-2 focus:ring-[#8be836]"
                    >
                </div>
            </div>

            <!-- Resumen y Pasarelas -->
            <div class="pt-4 border-t border-zinc-100 flex flex-col md:flex-row items-center justify-between gap-6">
                <div>
                    <span class="text-xs text-zinc-400 font-semibold block">Monto a recargar:</span>
                    <div class="text-3xl font-black text-zinc-950" x-text="'$' + finalAmount.toFixed(2)"></div>
                </div>

                <div class="flex flex-col sm:flex-row items-center gap-3 w-full md:w-auto">
                    <input type="hidden" id="wallet-recharge-amount" :value="finalAmount">

                    @if(app()->environment(['local', 'testing']))
                        <!-- Formulario de Recarga Inmediata (Solo entorno local/pruebas) -->
                        <form action="{{ route('wallet.deposit.simulate') }}" method="POST" class="w-full sm:w-auto">
                            @csrf
                            <input type="hidden" name="amount" :value="finalAmount">
                            <button type="submit" class="w-full sm:w-auto px-6 py-3 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-sm transition-all">
                                Recargar con 1-Click (Modo Prueba)
                            </button>
                        </form>
                    @endif

                    <!-- Botón de PayPal (Integración con API) -->
                    @if(config('services.paypal.client_id'))
                        <div id="paypal-button-container" class="w-full sm:w-auto"></div>
                    @endif
                </div>
            </div>

        </div>
    </div>

    <!-- Historial de Transacciones -->
    <div class="bg-white rounded-3xl p-6 md:p-8 border border-zinc-200/80 ">
        <h2 class="text-xl font-black text-zinc-900 tracking-tight mb-4">Movimientos de Cuenta</h2>

        <div class="divide-y divide-zinc-100">
            @forelse($transactions as $tx)
                <div class="py-3.5 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm {{ $tx->amount > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                            {{ $tx->amount > 0 ? '+' : '-' }}
                        </div>
                        <div>
                            <div class="font-bold text-sm text-zinc-900">{{ $tx->description }}</div>
                            <div class="text-xs text-zinc-400">
                                {{ $tx->created_at->format('d M, Y - H:i') }} • Ref: {{ $tx->reference_id ?? 'N/A' }}
                            </div>
                        </div>
                    </div>

                    <div class="text-right">
                        <div class="font-black text-sm {{ $tx->amount > 0 ? 'text-emerald-600' : 'text-zinc-900' }}">
                            {{ $tx->amount > 0 ? '+' : '' }}${{ number_format($tx->amount, 2) }}
                        </div>
                        <div class="text-[11px] text-zinc-400">
                            Saldo: ${{ number_format($tx->balance_after, 2) }}
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-8 text-zinc-400 text-sm">
                    Aún no tienes movimientos registrados en tu historial de créditos.
                </div>
            @endforelse
        </div>

        <div class="mt-4">
            {{ $transactions->links() }}
        </div>
    </div>

</div>

@if(config('services.paypal.client_id'))
    @push('scripts')
    <script src="https://www.paypal.com/sdk/js?client-id={{ config('services.paypal.client_id') }}&currency={{ config('services.paypal.currency', 'USD') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof paypal !== 'undefined') {
                paypal.Buttons({
                    createOrder: function(data, actions) {
                        const amountInput = document.getElementById('wallet-recharge-amount');
                        const amount = amountInput && parseFloat(amountInput.value) > 0 ? parseFloat(amountInput.value).toFixed(2) : '20.00';
                        return actions.order.create({
                            purchase_units: [{
                                custom_id: '{{ auth()->id() }}',
                                amount: { value: amount }
                            }]
                        });
                    },
                    onApprove: function(data, actions) {
                        return actions.order.capture().then(function() {
                            return fetch("{{ route('wallet.paypal.capture') }}", {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                },
                                body: JSON.stringify({
                                    order_id: data.orderID
                                })
                            }).then(async (res) => {
                                const payload = await res.json().catch(() => ({}));
                                if (res.ok && payload.success) {
                                    window.location.reload();
                                } else {
                                    alert(payload.error || payload.message || 'No se pudo verificar el pago de PayPal. Intenta nuevamente o contacta soporte.');
                                }
                            }).catch(() => {
                                alert('Error de conexión al verificar el pago con PayPal.');
                            });
                        });
                    },
                    onError: function() {
                        alert('Ocurrió un error al procesar el pago con PayPal.');
                    }
                }).render('#paypal-button-container');
            }
        });
    </script>
    @endpush
@endif
@endsection
