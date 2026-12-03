@extends('layouts.admin')

@section('content')
<div
    x-data="{
        showCommissionModal: {{ $errors->has('commission_percent') ? 'true' : 'false' }},
        rate: {{ json_encode((float) old('commission_percent', $commissionPercent)) }},
        get clampedRate() {
            const val = parseFloat(this.rate);
            if (isNaN(val)) return 0;
            return Math.max(0, Math.min(100, val));
        },
        get creatorShare() {
            return Math.max(0, 100 - this.clampedRate);
        },
        formatPct(n) {
            return parseFloat(n.toFixed(2)).toString();
        }
    }"
    class="space-y-8"
>
    
    <!-- Encabezado -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="w-2.5 h-2.5 rounded-full bg-[#8be836]"></span>
                <span class="text-xs font-black uppercase tracking-wider text-zinc-400">{{ __('Panel Financiero & Operativo') }}</span>
            </div>
            <h1 class="text-3xl font-black text-zinc-950 tracking-tight">{{ __('Rendimiento & Ganancias de edenti') }}</h1>
            <p class="text-xs text-zinc-500 mt-1">{{ __('Supervisa en tiempo real las comisiones de la plataforma, el volumen transaccionado y la salud financiera del marketplace.') }}</p>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <button
                type="button"
                @click="showCommissionModal = true"
                class="px-4 py-2.5 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs transition-all inline-flex items-center gap-2 cursor-pointer"
            >
                <i data-lucide="percent" class="w-3.5 h-3.5"></i>
                <span>{{ __('Comisión:') }} {{ $commissionPercentLabel }}%</span>
            </button>
            <a href="{{ route('admin.withdrawals.index') }}" class="px-4 py-2.5 rounded-full bg-white hover:bg-zinc-100 text-zinc-900 border border-zinc-200 font-bold text-xs transition-all inline-flex items-center gap-2">
                <i data-lucide="banknote" class="w-3.5 h-3.5 text-emerald-600"></i>
                <span>{{ __('Mín. Retiro:') }} ${{ number_format($minWithdrawalAmount, 2) }}</span>
            </a>
            <a href="{{ route('admin.export.sales') }}" class="px-4 py-2.5 rounded-full bg-white hover:bg-zinc-100 text-zinc-900 border border-zinc-200 font-bold text-xs transition-all inline-flex items-center gap-2">
                <i data-lucide="download" class="w-3.5 h-3.5 text-zinc-600"></i>
                <span>{{ __('Exportar CSV') }}</span>
            </a>
            <a href="{{ route('admin.libraries.index') }}" class="px-4 py-2.5 rounded-full bg-zinc-900 hover:bg-black text-white font-bold text-xs transition-all flex items-center gap-2">
                <i data-lucide="package" class="w-3.5 h-3.5"></i>
                <span>{{ __('Moderar Catálogo') }}</span>
            </a>
            {{-- Reclamaciones DMCA (Deshabilitado temporalmente)
            <a href="{{ route('admin.copyright.index') }}" class="px-4 py-2.5 rounded-full bg-red-600 hover:bg-red-700 text-white font-bold text-xs transition-all flex items-center gap-2">
                <i data-lucide="scale" class="w-3.5 h-3.5"></i>
                <span>Reclamaciones DMCA</span>
            </a>
            --}}
        </div>
    </div>

    <!-- PANEL EN TIEMPO REAL (APINATOR WEBSOCKET + USUARIOS CONECTADOS + GRÁFICO 7 DÍAS) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Control de WebSocket Apinator & Usuarios Conectados -->
        <div
            x-data="{
                enabled: {{ ($realtimeEnabled ?? true) ? 'true' : 'false' }},
                onlineUsers: {{ (int) ($onlineUsersCount ?? 0) }},
                busy: false,
                statusMessage: '',
                async toggleSocket() {
                    if (this.busy) return;
                    this.busy = true;
                    this.statusMessage = '';
                    try {
                        const res = await fetch('{{ route('admin.settings.realtime.toggle') }}', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json',
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({ enabled: !this.enabled })
                        });
                        const data = await res.json().catch(() => ({}));
                        if (res.ok && data.success) {
                            this.enabled = !!data.enabled;
                            this.onlineUsers = data.online_users ?? 0;
                            this.statusMessage = data.message || '';
                            if (this.enabled) {
                                setTimeout(() => window.location.reload(), 600);
                            }
                        }
                    } finally {
                        this.busy = false;
                    }
                }
            }"
            @edenti-online-users.window="onlineUsers = $event.detail.count"
            @edenti-realtime-status.window="enabled = !!$event.detail.enabled; if (!enabled) onlineUsers = 0;"
            class="lg:col-span-5 bg-white rounded-[28px] p-6 border border-zinc-200/80 flex flex-col justify-between gap-4"
        >
            <div class="flex items-start justify-between gap-3">
                <div>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider" :class="enabled ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200'">
                        <span class="w-2 h-2 rounded-full" :class="enabled ? 'bg-emerald-500 animate-pulse' : 'bg-rose-500'"></span>
                        <span x-text="enabled ? '{{ __('Apinator Conectado') }}' : '{{ __('Apinator Desconectado') }}'"></span>
                    </span>
                    <h3 class="text-base font-black text-zinc-950 mt-2">{{ __('Usuarios Conectados en Tiempo Real') }}</h3>
                    <p class="text-xs text-zinc-500 mt-0.5">{{ __('Comentarios, me gusta, guardados y notificaciones sincronizadas vía WebSocket.') }}</p>
                </div>
                <div class="text-right">
                    <div class="text-4xl font-black text-zinc-950 tabular-nums" data-online-users-count x-text="onlineUsers">{{ (int) ($onlineUsersCount ?? 0) }}</div>
                    <span class="text-[10px] font-bold uppercase text-zinc-400">{{ __('en línea ahora') }}</span>
                </div>
            </div>

            <p x-show="statusMessage" x-text="statusMessage" class="text-xs font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-xl px-3 py-2"></p>

            <div class="flex items-center justify-between gap-3 pt-3 border-t border-zinc-100">
                <span class="text-[11px] font-semibold text-zinc-500">
                    {{ __('Control maestro del servidor de sockets') }}
                </span>
                <button
                    type="button"
                    @click="toggleSocket()"
                    :disabled="busy"
                    class="px-4 py-2 rounded-full font-black text-xs transition-all cursor-pointer inline-flex items-center gap-1.5"
                    :class="enabled ? 'bg-rose-600 hover:bg-rose-700 text-white' : 'bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950'"
                >
                    <i data-lucide="radio" class="w-3.5 h-3.5"></i>
                    <span x-text="busy ? '...' : (enabled ? '{{ __('Desconectar Socket') }}' : '{{ __('Conectar Socket') }}')"></span>
                </button>
            </div>
        </div>

        <!-- Gráfico de Ingresos Últimos 7 Días -->
        @php
            $maxDayVol = max(1, (float) collect($dailyRevenue ?? [])->max('volume'));
        @endphp
        <div class="lg:col-span-7 bg-white rounded-[28px] p-6 border border-zinc-200/80 flex flex-col justify-between gap-4">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h3 class="text-base font-black text-zinc-950">{{ __('Actividad de Ventas (Últimos 7 días)') }}</h3>
                    <p class="text-xs text-zinc-500">{{ __('Volumen bruto diario y comisiones generadas por la plataforma.') }}</p>
                </div>
                <a href="{{ route('admin.export.sales') }}" class="text-xs font-bold text-zinc-600 hover:text-zinc-950 inline-flex items-center gap-1">
                    <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5"></i>
                    <span>{{ __('Descargar CSV') }}</span>
                </a>
            </div>

            <div class="grid grid-cols-7 gap-2 items-end h-36 pt-4">
                @foreach(($dailyRevenue ?? []) as $day)
                    @php
                        $pct = $day['volume'] > 0 ? max(12, round(($day['volume'] / $maxDayVol) * 100)) : 6;
                    @endphp
                    <div class="flex flex-col items-center gap-1.5 h-full justify-end group">
                        <span class="text-[10px] font-bold text-zinc-500 opacity-80 group-hover:opacity-100">
                            ${{ number_format($day['volume'], 0) }}
                        </span>
                        <div class="w-full max-w-[36px] rounded-t-xl transition-all {{ $day['volume'] > 0 ? 'bg-[#8be836] group-hover:bg-zinc-950' : 'bg-zinc-100' }}" style="height: {{ $pct }}%;" title="{{ $day['label'] }}: ${{ number_format($day['volume'], 2) }} ({{ $day['count'] }} ventas)"></div>
                        <span class="text-[10px] font-bold text-zinc-400 truncate">{{ $day['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- SECCIÓN HERO: TUS GANANCIAS COMO ADMINISTRADOR (COMISIONES DE LA PLATAFORMA) -->
    <div class="relative overflow-hidden rounded-[32px] p-7 md:p-9 bg-zinc-950 text-white border border-zinc-800">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            
            <!-- Bloque Principal: Tus Ganancias Netas -->
            <div class="lg:col-span-6 space-y-4">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#8be836]/20 text-[#8be836] text-xs font-black uppercase tracking-wider border border-[#8be836]/30">
                        <i data-lucide="coins" class="w-3.5 h-3.5"></i>
                        <span>{{ __('Tus Ganancias (Plataforma)') }}</span>
                    </span>
                    <span class="text-xs text-zinc-400 font-semibold">{{ __(':percent% de cada venta', ['percent' => $commissionPercentLabel]) }}</span>
                    <button
                        type="button"
                        @click="showCommissionModal = true"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-zinc-900 hover:bg-zinc-800 text-[#8be836] border border-zinc-700 text-[11px] font-bold transition-colors cursor-pointer"
                        title="{{ __('Modificar porcentaje de comisión por venta') }}"
                    >
                        <i data-lucide="sliders-horizontal" class="w-3 h-3"></i>
                        <span>{{ __('Cambiar %') }}</span>
                    </button>
                </div>

                <div>
                    <div class="text-xs text-zinc-400 font-bold uppercase tracking-wider">{{ __('Comisiones Totales Acumuladas') }}</div>
                    <div class="text-5xl md:text-6xl font-black text-white tracking-tight mt-1">
                        ${{ number_format($totalPlatformFees, 2) }}
                    </div>
                </div>

                <p class="text-xs text-zinc-400 leading-relaxed max-w-lg">
                    Este es el beneficio neto que la plataforma edenti retiene de forma automática e instantánea con cada compra de librería o ítem individual.
                </p>

                <div class="pt-4 border-t border-zinc-800 flex items-center gap-6 text-xs text-zinc-400">
                    <div>
                        <span class="block text-zinc-500 font-semibold text-[10px] uppercase">Comisión Promedio</span>
                        <strong class="text-white text-sm font-black">${{ number_format($averageFeePerSale, 2) }}</strong>
                    </div>
                    <div>
                        <span class="block text-zinc-500 font-semibold text-[10px] uppercase">Ventas Procesadas</span>
                        <strong class="text-white text-sm font-black">{{ $totalPurchases }} órdenes</strong>
                    </div>
                    <div>
                        <span class="block text-zinc-500 font-semibold text-[10px] uppercase">Usuarios Registrados</span>
                        <strong class="text-white text-sm font-black">{{ $totalUsers }} cuentas</strong>
                    </div>
                </div>
            </div>

            <!-- Bloque Lateral: Desglose Mensual y Distribución 90/10 -->
            <div class="lg:col-span-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                
                <!-- Tarjeta: Ganancias Este Mes -->
                <div class="p-5 rounded-2xl bg-zinc-900 border border-zinc-800 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold text-zinc-400 uppercase tracking-wider">Este Mes</span>
                        <span class="px-2 py-0.5 rounded-full bg-[#8be836]/20 text-[#8be836] text-[10px] font-black">Activo</span>
                    </div>
                    <div class="text-2xl font-black text-[#8be836]">${{ number_format($thisMonthPlatformFees, 2) }}</div>
                    <div class="text-[11px] text-zinc-400">
                        {{ $thisMonthCount }} ventas • Volumen: ${{ number_format($thisMonthVolume, 2) }}
                    </div>
                </div>

                <!-- Tarjeta: Volumen Bruto Transaccionado -->
                <div class="p-5 rounded-2xl bg-zinc-900 border border-zinc-800 space-y-2">
                    <span class="text-[11px] font-bold text-zinc-400 uppercase tracking-wider block">Volumen Bruto</span>
                    <div class="text-2xl font-black text-white">${{ number_format($totalSalesVolume, 2) }}</div>
                    <div class="text-[11px] text-zinc-400">
                        Total cobrado a clientes
                    </div>
                </div>

                <!-- Tarjeta: Pagado a Creadores ({{ $creatorSharePercentLabel }}%) -->
                <div class="p-5 rounded-2xl bg-zinc-900 border border-zinc-800 space-y-2">
                    <span class="text-[11px] font-bold text-zinc-400 uppercase tracking-wider block">Liquidado a Creadores</span>
                    <div class="text-2xl font-black text-blue-400">${{ number_format($totalSellerEarnings, 2) }}</div>
                    <div class="text-[11px] text-zinc-400">
                        {{ $creatorSharePercentLabel }}% repartido a los autores
                    </div>
                </div>

                <!-- Tarjeta: Ticket Promedio de Compra -->
                <div class="p-5 rounded-2xl bg-zinc-900 border border-zinc-800 space-y-2">
                    <span class="text-[11px] font-bold text-zinc-400 uppercase tracking-wider block">Ticket Promedio (AOV)</span>
                    <div class="text-2xl font-black text-white">${{ number_format($averageOrderValue, 2) }}</div>
                    <div class="text-[11px] text-zinc-400">
                        Gasto promedio por transacción
                    </div>
                </div>

            </div>

        </div>
    </div>

    <!-- TARJETAS DE KPIS FINANCIEROS Y DE ECOSISTEMA -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        
        <!-- KPI 1: Pasivo de Créditos de Usuarios -->
        <div class="p-6 rounded-[28px] bg-white border border-zinc-200/80 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-zinc-400 uppercase tracking-wider">Créditos en Circulación</span>
                <span class="p-2 rounded-xl bg-blue-50 text-blue-600 inline-flex items-center justify-center"><i data-lucide="credit-card" class="w-4 h-4"></i></span>
            </div>
            <div class="text-3xl font-black text-zinc-950">${{ number_format($totalWalletCirculation, 2) }}</div>
            <div class="text-[11px] text-zinc-500 font-semibold">
                Saldos disponibles en billeteras de compradores
            </div>
        </div>

        <!-- KPI 2: Ganancias Acumuladas en Creadores -->
        <div class="p-6 rounded-[28px] bg-white border border-zinc-200/80 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-zinc-400 uppercase tracking-wider">Ganancias de Creadores</span>
                <span class="p-2 rounded-xl bg-emerald-50 text-emerald-600 inline-flex items-center justify-center"><i data-lucide="users" class="w-4 h-4"></i></span>
            </div>
            <div class="text-3xl font-black text-zinc-950">${{ number_format($totalCreatorEarningsBalance, 2) }}</div>
            <div class="text-[11px] text-zinc-500 font-semibold">
                Saldo pendiente de conversión o retiro
            </div>
        </div>

        <!-- KPI 3: Descuentos Automáticos -->
        <div class="p-6 rounded-[28px] bg-white border border-zinc-200/80 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-zinc-400 uppercase tracking-wider">Descuentos Facilitados</span>
                <span class="p-2 rounded-xl bg-purple-50 text-purple-600 inline-flex items-center justify-center"><i data-lucide="percent" class="w-4 h-4"></i></span>
            </div>
            <div class="text-3xl font-black text-zinc-950">-${{ number_format($totalDiscountsGiven, 2) }}</div>
            <div class="text-[11px] text-zinc-500 font-semibold">
                {{ $purchasesWithDiscountCount }} compras con descuentos aplicados
            </div>
        </div>

        <!-- KPI 4: Catálogo Activo -->
        <div class="p-6 rounded-[28px] bg-white border border-zinc-200/80 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-zinc-400 uppercase tracking-wider">Librerías Publicadas</span>
                <span class="p-2 rounded-xl bg-amber-50 text-amber-600 inline-flex items-center justify-center"><i data-lucide="package" class="w-4 h-4"></i></span>
            </div>
            <div class="text-3xl font-black text-zinc-950">{{ $totalProducts }}</div>
            <div class="text-[11px] text-zinc-500 font-semibold">
                Colecciones e ítems en marketplace
            </div>
        </div>

    </div>

    <!-- SECCIÓN: DESGLOSE DE INGRESOS (PACKS VS ÍTEMS) Y TOP CREADORES -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        
        <!-- Desglose Packs vs Ítems -->
        <div class="lg:col-span-5 bg-white rounded-[32px] p-6 md:p-7 border border-zinc-200/80 space-y-5">
            <div class="flex items-center justify-between pb-3 border-b border-zinc-100">
                <h3 class="text-base font-black text-zinc-950 flex items-center gap-2">
                    <i data-lucide="bar-chart-3" class="w-4 h-4 text-zinc-700"></i>
                    <span>Origen de tus Comisiones</span>
                </h3>
                <span class="text-xs text-zinc-400 font-bold">{{ $commissionPercentLabel }}% Platform Fee</span>
            </div>

            <div class="space-y-4">
                <!-- Librerías completas -->
                <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-100 flex items-center justify-between">
                    <div>
                        <div class="text-xs font-black text-zinc-900 uppercase tracking-wider">Packs / Librerías Completas</div>
                        <div class="text-[11px] text-zinc-500 mt-0.5">{{ $librarySalesCount }} ventas • Volumen: ${{ number_format($libraryVolume, 2) }}</div>
                    </div>
                    <div class="text-right">
                        <div class="text-base font-black text-[#5a9c1e]">+${{ number_format($libraryPlatformFees, 2) }}</div>
                        <div class="text-[10px] text-zinc-400">Tu ganancia ({{ $commissionPercentLabel }}%)</div>
                    </div>
                </div>

                <!-- Ítems individuales -->
                <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-100 flex items-center justify-between">
                    <div>
                        <div class="text-xs font-black text-zinc-900 uppercase tracking-wider">Ítems Individuales</div>
                        <div class="text-[11px] text-zinc-500 mt-0.5">{{ $itemSalesCount }} ventas • Volumen: ${{ number_format($itemVolume, 2) }}</div>
                    </div>
                    <div class="text-right">
                        <div class="text-base font-black text-blue-600">+${{ number_format($itemPlatformFees, 2) }}</div>
                        <div class="text-[10px] text-zinc-400">Tu ganancia ({{ $commissionPercentLabel }}%)</div>
                    </div>
                </div>
            </div>

            <!-- Proporción Visual -->
            @php
                $totFees = $libraryPlatformFees + $itemPlatformFees;
                $libPct = $totFees > 0 ? round(($libraryPlatformFees / $totFees) * 100) : 50;
                $itemPct = 100 - $libPct;
            @endphp
            <div>
                <div class="flex justify-between text-[11px] font-bold text-zinc-500 mb-1.5">
                    <span>Librerías ({{ $libPct }}%)</span>
                    <span>Ítems ({{ $itemPct }}%)</span>
                </div>
                <div class="w-full h-3 bg-blue-100 rounded-full overflow-hidden flex">
                    <div class="bg-[#8be836] h-full" style="width: {{ $libPct }}%"></div>
                    <div class="bg-blue-500 h-full" style="width: {{ $itemPct }}%"></div>
                </div>
            </div>

            <p class="text-[11px] text-zinc-400 leading-relaxed">
                Tanto la compra de paquetes completos como la adquisición de ítems unitarios aportan el {{ $commissionPercentLabel }}% de su valor final directamente a las comisiones de la plataforma.
            </p>
        </div>

        <!-- Top Creadores más Rentables para la Plataforma -->
        <div class="lg:col-span-7 bg-white rounded-[32px] p-6 md:p-7 border border-zinc-200/80 space-y-5">
            <div class="flex items-center justify-between pb-3 border-b border-zinc-100">
                <h3 class="text-base font-black text-zinc-950 flex items-center gap-2">
                    <i data-lucide="trophy" class="w-4 h-4 text-zinc-700"></i>
                    <span>Creadores que Más Comisiones Generan</span>
                </h3>
                <span class="text-xs text-zinc-400 font-bold">Top Rentabilidad</span>
            </div>

            @if(count($topSellers) > 0)
                <div class="space-y-3">
                    @foreach($topSellers as $sellerData)
                        <div class="p-3.5 rounded-2xl bg-zinc-50 border border-zinc-100 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 rounded-full overflow-hidden bg-zinc-200 flex-shrink-0 border border-zinc-200">
                                    <img 
                                        src="{{ $sellerData['avatar'] ?: 'https://ui-avatars.com/api/?name=' . urlencode($sellerData['name']) . '&background=8be836&color=111' }}" 
                                        alt="{{ $sellerData['name'] }}" 
                                        class="w-full h-full object-cover"
                                    >
                                </div>
                                <div class="min-w-0">
                                    <div class="text-xs font-black text-zinc-900 truncate">{{ $sellerData['name'] }}</div>
                                    <div class="text-[11px] text-zinc-400 truncate">{{ $sellerData['sales_count'] }} ventas • Bruto: ${{ number_format($sellerData['gross_volume'], 2) }}</div>
                                </div>
                            </div>

                            <div class="text-right flex-shrink-0">
                                <div class="text-sm font-black text-[#5a9c1e]">+${{ number_format($sellerData['platform_fees'], 2) }}</div>
                                <div class="text-[10px] text-zinc-400">Comisión edenti ({{ $commissionPercentLabel }}%)</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-10 text-xs text-zinc-400">
                    Aún no hay suficientes transacciones registradas para clasificar a los creadores.
                </div>
            @endif
        </div>

    </div>

    <!-- TABLA DE VENTAS RECIENTES CON DESGLOSE DE COMISIÓN -->
    <div class="bg-white rounded-[32px] p-6 md:p-8 border border-zinc-200/80 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-black text-zinc-950 tracking-tight">Últimas Transacciones en el Marketplace</h2>
                <p class="text-xs text-zinc-500">Monitoreo en tiempo real del flujo de ventas y retención de comisiones.</p>
            </div>
            <a href="{{ route('admin.libraries.index') }}" class="text-xs font-bold text-zinc-600 hover:text-zinc-950">
                Ver Catálogo Completo →
            </a>
        </div>

        @if($recentPurchases->count() > 0)
            <div class="overflow-x-auto">
                <table class="table w-full text-sm">
                    <thead>
                        <tr class="border-b border-zinc-200 text-zinc-400 text-xs uppercase tracking-wider">
                            <th>Fecha</th>
                            <th>Recurso / Ítem</th>
                            <th>Vendedor</th>
                            <th>Comprador</th>
                            <th>Total Pagado</th>
                            <th>Liquidado ({{ $creatorSharePercentLabel }}%)</th>
                            <th class="text-right">Tu Comisión ({{ $commissionPercentLabel }}%)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentPurchases as $purchase)
                            <tr class="border-b border-zinc-100 hover:bg-zinc-50 transition-colors">
                                <td class="text-xs text-zinc-500 font-mono">
                                    {{ $purchase->created_at->format('d/m/Y H:i') }}
                                </td>

                                <td>
                                    <div class="min-w-0">
                                        @if($purchase->product_item_id && $purchase->productItem)
                                            <div class="font-extrabold text-sm text-zinc-900 truncate">
                                                {{ $purchase->productItem->title }}
                                            </div>
                                            <div class="text-[11px] text-zinc-400 truncate">
                                                Ítem de: {{ $purchase->product->title }}
                                            </div>
                                        @else
                                            <div class="font-extrabold text-sm text-zinc-900 truncate">
                                                {{ $purchase->product->title ?? 'Recurso' }}
                                            </div>
                                            <div class="text-[11px] text-zinc-400">Librería completa</div>
                                        @endif
                                    </div>
                                </td>

                                <td class="text-xs text-zinc-700 font-medium">
                                    {{ $purchase->seller->name ?? 'Vendedor' }}
                                </td>

                                <td class="text-xs text-zinc-700 font-medium">
                                    {{ $purchase->buyer->name ?? 'Comprador' }}
                                </td>

                                <td class="text-xs font-bold text-zinc-900">
                                    ${{ number_format($purchase->price_paid, 2) }}
                                    @if($purchase->discount_amount > 0)
                                        <span class="block text-[10px] text-emerald-600 font-normal">
                                            (Desc: -${{ number_format($purchase->discount_amount, 2) }})
                                        </span>
                                    @endif
                                </td>

                                <td class="text-xs text-zinc-500 font-mono">
                                    ${{ number_format($purchase->seller_earnings, 2) }}
                                </td>

                                <td class="text-right">
                                    <span class="font-black text-sm text-emerald-700">
                                        +${{ number_format($purchase->platform_fee, 2) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-center py-12 text-zinc-400 text-xs">
                Aún no hay compras registradas en la plataforma.
            </div>
        @endif
    </div>

    <!-- MODAL: CONFIGURAR PORCENTAJE DE COMISIÓN POR VENTA -->
    <div
        x-show="showCommissionModal"
        x-cloak
        @keydown.escape.window="showCommissionModal = false"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/65 backdrop-blur-sm"
        style="display: none;"
    >
        <div
            @click.away="showCommissionModal = false"
            x-show="showCommissionModal"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            class="bg-white rounded-[32px] p-6 md:p-8 max-w-md w-full border border-zinc-200/80 text-zinc-900 space-y-5"
        >
            <div class="flex items-center justify-between">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#8be836]/25 text-zinc-950 text-[11px] font-black uppercase tracking-wider">
                    <i data-lucide="percent" class="w-3.5 h-3.5"></i>
                    <span>Comisión de Plataforma</span>
                </span>
                <button
                    type="button"
                    @click="showCommissionModal = false"
                    class="text-zinc-400 hover:text-zinc-900 p-1 inline-flex items-center cursor-pointer"
                    aria-label="Cerrar"
                >
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <div>
                <h3 class="text-xl font-black text-zinc-950 tracking-tight">Cambiar comisión por venta</h3>
                <p class="text-xs text-zinc-500 mt-1">
                    Define el porcentaje que edenti retiene automáticamente en cada nueva venta de librerías o ítems individuales.
                </p>
            </div>

            <form action="{{ route('admin.settings.commission.update') }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="commission_percent" class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">
                        Porcentaje de comisión (%) *
                    </label>
                    <div class="relative">
                        <input
                            id="commission_percent"
                            type="number"
                            name="commission_percent"
                            step="0.01"
                            min="0"
                            max="100"
                            required
                            x-model.number="rate"
                            class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-3 pl-4 pr-10 text-xl font-black text-zinc-950 focus:outline-none focus:ring-2 focus:ring-[#8be836]"
                        >
                        <span class="absolute inset-y-0 right-0 pr-4 flex items-center text-zinc-400 font-black text-base">%</span>
                    </div>
                    @error('commission_percent')
                        <p class="text-xs text-red-600 font-bold mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Accesos rápidos -->
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-[11px] font-bold text-zinc-400">Rápido:</span>
                    @foreach([5, 10, 15, 20, 25] as $preset)
                        <button
                            type="button"
                            @click="rate = {{ $preset }}"
                            :class="clampedRate === {{ $preset }} ? 'bg-zinc-950 text-[#8be836] border-zinc-950' : 'bg-zinc-100 text-zinc-700 border-zinc-200 hover:bg-zinc-200'"
                            class="px-3 py-1 rounded-full text-xs font-black border transition-colors cursor-pointer"
                        >
                            {{ $preset }}%
                        </button>
                    @endforeach
                </div>

                <!-- Simulación en vivo -->
                <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200/80 space-y-2.5 text-xs">
                    <div class="flex items-center justify-between font-bold">
                        <span class="text-zinc-600">Plataforma edenti:</span>
                        <span class="text-emerald-700 font-black" x-text="formatPct(clampedRate) + '% ($' + clampedRate.toFixed(2) + ' de $100)'"></span>
                    </div>
                    <div class="flex items-center justify-between font-bold">
                        <span class="text-zinc-600">Recibe el creador:</span>
                        <span class="text-zinc-950 font-black" x-text="formatPct(creatorShare) + '% ($' + creatorShare.toFixed(2) + ' de $100)'"></span>
                    </div>
                    <div class="w-full h-2.5 rounded-full bg-zinc-200 overflow-hidden flex">
                        <div class="bg-[#8be836] h-full transition-all" :style="'width: ' + clampedRate + '%'"></div>
                        <div class="bg-zinc-900 h-full transition-all" :style="'width: ' + creatorShare + '%'"></div>
                    </div>
                    <p class="text-[11px] text-zinc-400">
                        Solo afecta a las ventas futuras; las transacciones anteriores mantienen su comisión histórica.
                    </p>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button
                        type="button"
                        @click="showCommissionModal = false"
                        class="px-4 py-2.5 rounded-full text-xs font-bold text-zinc-600 hover:bg-zinc-100 cursor-pointer"
                    >
                        Cancelar
                    </button>
                    <button
                        type="submit"
                        class="px-6 py-2.5 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs transition-all cursor-pointer"
                    >
                        Guardar Comisión
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
