@extends('layouts.creator')

@section('content')
<div 
    x-data="{ 
        showConvertModal: false,
        convertAmount: Math.min(20, {{ $earningsBalance }}),
        maxEarnings: {{ $earningsBalance }},
        setAmount(val) {
            this.convertAmount = Math.min(val, this.maxEarnings);
        }
    }" 
    class="space-y-8"
>

    <!-- Encabezado -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-black text-zinc-950 tracking-tight">Ventas & Rendimiento Financiero</h1>
            <p class="text-xs text-zinc-500 mt-1">Supervisa tus ingresos de creador, métricas clave (KPIs), ventas y conversión de saldo.</p>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('creator.export.sales') }}" class="px-4 py-2.5 rounded-full bg-white hover:bg-zinc-100 text-zinc-900 border border-zinc-200 font-bold text-xs transition-all inline-flex items-center gap-2">
                <i data-lucide="download" class="w-3.5 h-3.5 text-zinc-600"></i>
                <span>{{ __('Exportar CSV') }}</span>
            </a>
            <button 
                type="button" 
                @click="showConvertModal = true" 
                class="px-4 py-2.5 rounded-full bg-zinc-900 hover:bg-zinc-800 text-white font-bold text-xs transition-all flex items-center gap-2"
                {{ $earningsBalance <= 0 ? 'disabled opacity-60 cursor-not-allowed' : '' }}
            >
                <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                <span>{{ __('Recargar Créditos desde Ganancias') }}</span>
            </button>
            <a href="{{ route('products.create') }}" class="px-5 py-2.5 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs transition-transform hover:scale-105">
                + {{ __('Subir Nueva Librería') }}
            </a>
        </div>
    </div>

    <!-- GRÁFICO DE GANANCIAS ÚLTIMOS 7 DÍAS -->
    @if(!empty($dailyEarnings))
        @php $maxCreatorDay = max(1, (float) collect($dailyEarnings)->max('earnings')); @endphp
        <div class="bg-white rounded-[28px] p-6 border border-zinc-200/80 space-y-4">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-black text-zinc-950">{{ __('Tus Ganancias Netas (Últimos 7 días)') }}</h2>
                    <p class="text-xs text-zinc-500">{{ __('Resumen diario de ventas completadas en tu estudio.') }}</p>
                </div>
                <a href="{{ route('creator.export.sales') }}" class="text-xs font-bold text-zinc-600 hover:text-zinc-950 inline-flex items-center gap-1">
                    <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5"></i>
                    <span>{{ __('Descargar CSV') }}</span>
                </a>
            </div>
            <div class="grid grid-cols-7 gap-2 items-end h-32 pt-2">
                @foreach($dailyEarnings as $day)
                    @php $pct = $day['earnings'] > 0 ? max(14, round(($day['earnings'] / $maxCreatorDay) * 100)) : 8; @endphp
                    <div class="flex flex-col items-center gap-1.5 h-full justify-end group">
                        <span class="text-[10px] font-bold text-zinc-500">${{ number_format($day['earnings'], 0) }}</span>
                        <div class="w-full max-w-[36px] rounded-t-xl transition-all {{ $day['earnings'] > 0 ? 'bg-[#8be836] group-hover:bg-zinc-950' : 'bg-zinc-100' }}" style="height: {{ $pct }}%;" title="{{ $day['label'] }}: ${{ number_format($day['earnings'], 2) }} ({{ $day['count'] }} ventas)"></div>
                        <span class="text-[10px] font-bold text-zinc-400">{{ $day['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- ANALÍTICA AVANZADA POR LIBRERÍA (EMBUDO: VISTAS -> PREVIEWS -> VENTAS -> CONVERSIÓN) -->
    @if(!empty($libraryAnalytics['by_product']))
        @php $aSum = $libraryAnalytics['summary']; @endphp
        <div class="bg-white rounded-[28px] p-6 border border-zinc-200/80 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-black text-zinc-950 flex items-center gap-2">
                        <i data-lucide="bar-chart-2" class="w-4 h-4 text-[#6fae2b]"></i>
                        <span>{{ __('Analítica Avanzada por Librería') }}</span>
                    </h2>
                    <p class="text-xs text-zinc-500">{{ __('Mide cuántas visitas y reproducciones de preview se convierten en ventas para optimizar portadas y demos.') }}</p>
                </div>
                <div class="flex items-center gap-2 text-xs font-bold">
                    <span class="px-3 py-1 rounded-full bg-zinc-100 text-zinc-700">{{ __('Vistas:') }} {{ number_format($aSum['total_views']) }}</span>
                    <span class="px-3 py-1 rounded-full bg-zinc-100 text-zinc-700">{{ __('Previews:') }} {{ number_format($aSum['total_previews']) }}</span>
                    <span class="px-3 py-1 rounded-full bg-[#8be836]/25 text-zinc-950 font-black">{{ __('Conversión:') }} {{ $aSum['avg_conversion_rate'] }}%</span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="table w-full text-xs">
                    <thead>
                        <tr class="text-zinc-400 border-b border-zinc-100 uppercase tracking-wider text-[10px]">
                            <th>{{ __('Librería') }}</th>
                            <th class="text-right">{{ __('Vistas') }}</th>
                            <th class="text-right">{{ __('Previews') }}</th>
                            <th class="text-right">{{ __('Interés Preview') }}</th>
                            <th class="text-right">{{ __('Ventas') }}</th>
                            <th class="text-right">{{ __('Conversión') }}</th>
                            <th class="text-right">{{ __('Ganancias') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @foreach($libraryAnalytics['by_product'] as $row)
                            <tr class="hover:bg-zinc-50/70">
                                <td>
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <img src="{{ $row['cover_url'] }}" alt="{{ $row['title'] }}" class="w-9 h-9 rounded-xl object-cover border border-zinc-200 flex-shrink-0">
                                        <span class="font-extrabold text-zinc-900 truncate max-w-[200px]">{{ $row['title'] }}</span>
                                    </div>
                                </td>
                                <td class="text-right font-bold tabular-nums text-zinc-700">{{ number_format($row['views']) }}</td>
                                <td class="text-right font-bold tabular-nums text-zinc-700">{{ number_format($row['previews']) }}</td>
                                <td class="text-right font-bold tabular-nums text-zinc-500">{{ $row['preview_rate'] }}%</td>
                                <td class="text-right font-black tabular-nums text-zinc-950">{{ number_format($row['sales']) }}</td>
                                <td class="text-right">
                                    <span class="px-2.5 py-0.5 rounded-full font-black tabular-nums {{ $row['conversion_rate'] >= 5 ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : ($row['conversion_rate'] > 0 ? 'bg-[#8be836]/25 text-zinc-950' : 'bg-zinc-100 text-zinc-500') }}">
                                        {{ $row['conversion_rate'] }}%
                                    </span>
                                </td>
                                <td class="text-right font-black tabular-nums text-zinc-950">${{ number_format($row['earnings'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- SECCIÓN: DOS BALANCES SEPARADOS (Ganancias de Ventas vs Créditos para Comprar) -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        
        <!-- Tarjeta 1: Saldo de Ganancias por Ventas (Creador) -->
        <div class="relative overflow-hidden rounded-[32px] p-7 md:p-8 bg-gradient-to-br from-zinc-900 via-zinc-900 to-zinc-950 text-white border border-zinc-800 flex flex-col justify-between">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#8be836]/20 text-[#8be836] text-[11px] font-black uppercase tracking-wider border border-[#8be836]/30">
                        <i data-lucide="coins" class="w-3.5 h-3.5"></i>
                        <span>{{ __('Ganancias de Creador') }}</span>
                    </span>
                    <span class="text-xs text-zinc-400 font-semibold">{{ __('Neto tras fee del :percent%', ['percent' => $commissionPercentLabel]) }}</span>
                </div>

                <div>
                    <div class="text-xs text-zinc-400 font-bold uppercase tracking-wider">{{ __('Saldo de Ganancias Disponibles') }}</div>
                    <div class="text-4xl md:text-5xl font-black text-white tracking-tight mt-1">
                        ${{ number_format($earningsBalance, 2) }}
                    </div>
                </div>

                <p class="text-xs text-zinc-400 leading-relaxed">
                    Dinero generado por las compras de tus librerías e ítems. Separado de tus créditos para que puedas reinvertirlo o transferirlo según lo decidas.
                </p>
            </div>

            <div class="pt-6 mt-6 border-t border-zinc-800/80 flex items-center justify-between gap-3 flex-wrap">
                <div class="text-xs text-zinc-400 font-medium">
                    Total transferido a créditos: <strong class="text-white font-black">${{ number_format($totalConverted, 2) }}</strong>
                    <span class="block text-[11px] text-zinc-500 mt-0.5">Mínimo para retiro: <strong class="text-zinc-300">${{ number_format($minWithdrawalAmount, 2) }}</strong></span>
                </div>

                <div class="flex items-center gap-2 flex-wrap">
                    <a
                        href="{{ route('creator.withdrawals.index') }}"
                        class="px-4 py-2 rounded-full bg-white hover:bg-zinc-100 text-zinc-950 font-black text-xs transition-all inline-flex items-center gap-1.5"
                    >
                        <i data-lucide="banknote" class="w-3.5 h-3.5"></i>
                        <span>{{ __('Retirar Dinero') }}</span>
                    </a>

                    <button 
                        type="button" 
                        @click="showConvertModal = true" 
                        class="px-4 py-2 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs transition-all cursor-pointer {{ $earningsBalance <= 0 ? 'opacity-50 cursor-not-allowed' : '' }}"
                        {{ $earningsBalance <= 0 ? 'disabled' : '' }}
                    >
                        {{ __('Recargar Créditos →') }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Tarjeta 2: Saldo de Créditos para Compras (Marketplace) -->
        <div class="relative overflow-hidden rounded-[32px] p-7 md:p-8 bg-white border border-zinc-200/90 flex flex-col justify-between">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-[11px] font-black uppercase tracking-wider border border-blue-200">
                        <i data-lucide="credit-card" class="w-3.5 h-3.5"></i>
                        <span>Créditos para Compras</span>
                    </span>
                    <span class="text-xs text-zinc-400 font-semibold">Para el Marketplace</span>
                </div>

                <div>
                    <div class="text-xs text-zinc-400 font-bold uppercase tracking-wider">Créditos Disponibles en Cuenta</div>
                    <div class="text-4xl md:text-5xl font-black text-zinc-950 tracking-tight mt-1">
                        ${{ number_format($creditsBalance, 2) }}
                    </div>
                </div>

                <p class="text-xs text-zinc-500 leading-relaxed">
                    Utiliza tus créditos en edenti para adquirir presets, librerías completas, sonidos o vídeos de otros creadores sin comisión por transacción.
                </p>
            </div>

            <div class="pt-6 mt-6 border-t border-zinc-100 flex items-center justify-between gap-3 flex-wrap">
                <a href="{{ route('wallet.index') }}" class="text-xs font-bold text-zinc-600 hover:text-zinc-950 transition-colors">
                    Ver historial de transacciones →
                </a>

                <div class="flex items-center gap-2">
                    <a href="{{ route('home') }}" class="px-3.5 py-2 rounded-full bg-zinc-100 hover:bg-zinc-200 text-zinc-800 font-bold text-xs transition-colors">
                        Explorar
                    </a>
                    <a href="{{ route('wallet.index') }}#recargar" class="px-3.5 py-2 rounded-full bg-zinc-900 hover:bg-zinc-800 text-white font-bold text-xs transition-colors">
                        + Recargar con PayPal
                    </a>
                </div>
            </div>
        </div>

    </div>

    <!-- TARJETAS DE KPIS PRINCIPALES -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        
        <!-- KPI 1: Ganancias Netas Totales -->
        <div class="p-6 rounded-[28px] bg-white border border-zinc-200/80 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-zinc-400 uppercase tracking-wider">Ganancias Netas Históricas</span>
                <span class="p-2 rounded-xl bg-emerald-50 text-emerald-600 inline-flex items-center justify-center"><i data-lucide="dollar-sign" class="w-4 h-4"></i></span>
            </div>
            <div class="text-3xl font-black text-zinc-950">${{ number_format($totalEarnings, 2) }}</div>
            <div class="text-[11px] text-zinc-500 font-semibold">
                {{ $totalSalesCount }} {{ $totalSalesCount === 1 ? 'venta realizada' : 'ventas realizadas' }}
            </div>
        </div>

        <!-- KPI 2: Volumen Bruto & Comisión -->
        <div class="p-6 rounded-[28px] bg-white border border-zinc-200/80 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-zinc-400 uppercase tracking-wider">Volumen Bruto Facturado</span>
                <span class="p-2 rounded-xl bg-amber-50 text-amber-600 inline-flex items-center justify-center"><i data-lucide="trending-up" class="w-4 h-4"></i></span>
            </div>
            <div class="text-3xl font-black text-zinc-950">${{ number_format($totalGross, 2) }}</div>
            <div class="text-[11px] text-zinc-500 font-semibold">
                Comisión plataforma ({{ $commissionPercentLabel }}%): -${{ number_format($totalPlatformFee, 2) }}
            </div>
        </div>

        <!-- KPI 3: Ticket Promedio por Venta (AOV) -->
        <div class="p-6 rounded-[28px] bg-white border border-zinc-200/80 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-zinc-400 uppercase tracking-wider">Ticket Promedio (AOV)</span>
                <span class="p-2 rounded-xl bg-blue-50 text-blue-600 inline-flex items-center justify-center"><i data-lucide="target" class="w-4 h-4"></i></span>
            </div>
            <div class="text-3xl font-black text-zinc-950">${{ number_format($averageOrderValue, 2) }}</div>
            <div class="text-[11px] text-zinc-500 font-semibold">
                Ganancia media por venta: ${{ number_format($averageEarningsPerSale, 2) }}
            </div>
        </div>

        <!-- KPI 4: Rendimiento Mes en Curso -->
        <div class="p-6 rounded-[28px] bg-white border border-zinc-200/80 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-zinc-400 uppercase tracking-wider">Ventas de Este Mes</span>
                <span class="p-2 rounded-xl bg-purple-50 text-purple-600 inline-flex items-center justify-center"><i data-lucide="calendar" class="w-4 h-4"></i></span>
            </div>
            <div class="text-3xl font-black text-zinc-950">${{ number_format($thisMonthEarnings, 2) }}</div>
            <div class="text-[11px] text-zinc-500 font-semibold">
                {{ $thisMonthCount }} ventas (Bruto: ${{ number_format($thisMonthGross, 2) }})
            </div>
        </div>

    </div>

    <!-- SECCIÓN DE KPIS SECUNDARIOS Y DESGLOSE -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        
        <!-- Tarjeta: Desglose Packs vs Ítems -->
        <div class="bg-white rounded-[32px] p-6 border border-zinc-200/80 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-black uppercase tracking-wider text-zinc-900 flex items-center gap-2">
                    <i data-lucide="package" class="w-4 h-4 text-zinc-700"></i>
                    <span>Packs Completos vs Ítems</span>
                </h3>
            </div>

            <div class="space-y-3">
                <!-- Librerías completas -->
                <div class="p-3.5 rounded-2xl bg-zinc-50 border border-zinc-100 flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold text-zinc-900">Librerías Completas</div>
                        <div class="text-[11px] text-zinc-400">{{ $librarySalesCount }} compras registradas</div>
                    </div>
                    <div class="text-right">
                        <div class="text-sm font-black text-zinc-900">${{ number_format($libraryGross, 2) }}</div>
                        <div class="text-[10px] text-zinc-400">Total bruto</div>
                    </div>
                </div>

                <!-- Ítems individuales -->
                <div class="p-3.5 rounded-2xl bg-zinc-50 border border-zinc-100 flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold text-zinc-900">Ítems Individuales</div>
                        <div class="text-[11px] text-zinc-400">{{ $itemSalesCount }} compras registradas</div>
                    </div>
                    <div class="text-right">
                        <div class="text-sm font-black text-zinc-900">${{ number_format($itemGross, 2) }}</div>
                        <div class="text-[10px] text-zinc-400">Total bruto</div>
                    </div>
                </div>
            </div>

            <!-- Barra de proporción -->
            @php
                $totalUnits = $librarySalesCount + $itemSalesCount;
                $libPct = $totalUnits > 0 ? round(($librarySalesCount / $totalUnits) * 100) : 50;
                $itemPct = 100 - $libPct;
            @endphp
            <div>
                <div class="flex justify-between text-[11px] font-bold text-zinc-500 mb-1">
                    <span>Packs ({{ $libPct }}%)</span>
                    <span>Ítems ({{ $itemPct }}%)</span>
                </div>
                <div class="w-full h-2.5 bg-blue-100 rounded-full overflow-hidden flex">
                    <div class="bg-[#8be836] h-full" style="width: {{ $libPct }}%"></div>
                    <div class="bg-blue-500 h-full" style="width: {{ $itemPct }}%"></div>
                </div>
            </div>
        </div>

        <!-- Tarjeta: Impacto de Descuentos y Promociones -->
        <div class="bg-white rounded-[32px] p-6 border border-zinc-200/80 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-black uppercase tracking-wider text-zinc-900 flex items-center gap-2">
                    <i data-lucide="percent" class="w-4 h-4 text-zinc-700"></i>
                    <span>Descuentos & Ofertas</span>
                </h3>
                <a href="{{ route('seller.discounts.index') }}" class="text-xs font-bold text-[#5a9c1e] hover:underline">
                    Gestionar →
                </a>
            </div>

            <div class="space-y-3">
                <div class="p-3.5 rounded-2xl bg-zinc-50 border border-zinc-100 flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold text-zinc-900">Ventas con Descuento</div>
                        <div class="text-[11px] text-zinc-400">Compras con ofertas automáticas</div>
                    </div>
                    <div class="text-right">
                        <div class="text-sm font-black text-zinc-900">{{ $salesWithDiscountCount }}</div>
                        <div class="text-[10px] text-zinc-400">
                            {{ $totalSalesCount > 0 ? round(($salesWithDiscountCount / $totalSalesCount) * 100, 1) : 0 }}% del total
                        </div>
                    </div>
                </div>

                <div class="p-3.5 rounded-2xl bg-zinc-50 border border-zinc-100 flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold text-zinc-900">Descuento Total Otorgado</div>
                        <div class="text-[11px] text-zinc-400">Ahorro facilitado a tus compradores</div>
                    </div>
                    <div class="text-right">
                        <div class="text-sm font-black text-emerald-600">-${{ number_format($totalDiscountsGiven, 2) }}</div>
                        <div class="text-[10px] text-zinc-400">Incentivo promocional</div>
                    </div>
                </div>
            </div>

            <p class="text-[11px] text-zinc-400">
                Los descuentos automáticos reducen el precio mostrado en el marketplace y potencian la conversión de tu catálogo.
            </p>
        </div>

        <!-- Tarjeta: Top Recursos Más Vendidos -->
        <div class="bg-white rounded-[32px] p-6 border border-zinc-200/80 space-y-4">
            <h3 class="text-sm font-black uppercase tracking-wider text-zinc-900 flex items-center gap-2">
                <i data-lucide="trophy" class="w-4 h-4 text-zinc-700"></i>
                <span>Top Recursos Más Vendidos</span>
            </h3>

            @if($topProducts->count() > 0)
                <div class="space-y-2.5">
                    @foreach($topProducts as $top)
                        <div class="flex items-center gap-3 p-2.5 rounded-2xl hover:bg-zinc-50 transition-colors border border-transparent hover:border-zinc-100">
                            <div class="w-10 h-10 rounded-xl overflow-hidden bg-black flex-shrink-0">
                                @if($top['cover_url'])
                                    <img src="{{ $top['cover_url'] }}" alt="{{ $top['title'] }}" class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full bg-zinc-800 flex items-center justify-center text-white"><i data-lucide="package" class="w-4 h-4"></i></div>
                                @endif
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="text-xs font-bold text-zinc-900 truncate">{{ $top['title'] }}</div>
                                <div class="text-[11px] text-zinc-400">{{ $top['count'] }} {{ $top['count'] === 1 ? 'venta' : 'ventas' }}</div>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <div class="text-xs font-black text-emerald-700">+${{ number_format($top['earnings'], 2) }}</div>
                                <div class="text-[10px] text-zinc-400">Ganancia neta</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-6 text-xs text-zinc-400">
                    Aún no hay suficientes ventas para generar el top de recursos.
                </div>
            @endif
        </div>

    </div>

    <!-- TABLA DE VENTAS RECIENTES -->
    <div class="bg-white rounded-[32px] p-6 md:p-8 border border-zinc-200/80 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-black text-zinc-950 tracking-tight">Historial de Ventas Recientes</h2>
                <p class="text-xs text-zinc-500">Transacciones generadas por compradores en el marketplace.</p>
            </div>

            <!-- Filtro de Tipo de Venta -->
            <div class="flex items-center gap-1.5 p-1 rounded-2xl bg-zinc-100 text-xs font-bold">
                <a 
                    href="{{ route('creator.sales') }}" 
                    class="px-3 py-1.5 rounded-xl transition-all {{ !request('type') ? 'bg-white text-zinc-950' : 'text-zinc-600 hover:text-zinc-950' }}"
                >
                    Todas ({{ $totalSalesCount }})
                </a>
                <a 
                    href="{{ route('creator.sales', ['type' => 'libraries']) }}" 
                    class="px-3 py-1.5 rounded-xl transition-all {{ request('type') === 'libraries' ? 'bg-white text-zinc-950' : 'text-zinc-600 hover:text-zinc-950' }}"
                >
                    Librerías ({{ $librarySalesCount }})
                </a>
                <a 
                    href="{{ route('creator.sales', ['type' => 'items']) }}" 
                    class="px-3 py-1.5 rounded-xl transition-all {{ request('type') === 'items' ? 'bg-white text-zinc-950' : 'text-zinc-600 hover:text-zinc-950' }}"
                >
                    Ítems ({{ $itemSalesCount }})
                </a>
            </div>
        </div>

        @if($sales->count() > 0)
            <div class="overflow-x-auto">
                <table class="table w-full text-sm">
                    <thead>
                        <tr class="border-b border-zinc-200 text-zinc-400 text-xs uppercase tracking-wider">
                            <th>Fecha</th>
                            <th>Recurso Vendido</th>
                            <th>Tipo</th>
                            <th>Comprador</th>
                            <th>Precio Cobrado</th>
                            <th>Fee ({{ $commissionPercentLabel }}%)</th>
                            <th class="text-right">Tu Ganancia</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sales as $sale)
                            <tr class="border-b border-zinc-100 hover:bg-zinc-50 transition-colors">
                                <td class="text-xs text-zinc-500 font-mono">
                                    {{ $sale->created_at->format('d/m/Y H:i') }}
                                </td>

                                <td>
                                    <div class="min-w-0">
                                        @if($sale->product_item_id && $sale->productItem)
                                            <div class="font-extrabold text-sm text-zinc-900 truncate">
                                                {{ $sale->productItem->title }}
                                            </div>
                                            <div class="text-[11px] text-zinc-400 truncate">
                                                De: {{ $sale->product->title }}
                                            </div>
                                        @else
                                            <div class="font-extrabold text-sm text-zinc-900 truncate">
                                                {{ $sale->product->title }}
                                            </div>
                                            <div class="text-[11px] text-zinc-400">Colección completa</div>
                                        @endif
                                    </div>
                                </td>

                                <td>
                                    @if($sale->product_item_id)
                                        <span class="px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 font-black text-[10px] uppercase tracking-wider border border-blue-200">
                                            Ítem
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full bg-[#8be836]/20 text-zinc-900 font-black text-[10px] uppercase tracking-wider border border-[#8be836]/40">
                                            Librería
                                        </span>
                                    @endif
                                </td>

                                <td class="text-xs text-zinc-700 font-medium">
                                    {{ $sale->buyer->name ?? 'Usuario' }}
                                </td>

                                <td class="text-xs font-bold text-zinc-900">
                                    ${{ number_format($sale->price_paid, 2) }}
                                    @if($sale->discount_amount > 0)
                                        <span class="block text-[10px] text-emerald-600 font-normal">
                                            (Desc: -${{ number_format($sale->discount_amount, 2) }})
                                        </span>
                                    @endif
                                </td>

                                <td class="text-xs text-zinc-500 font-mono">
                                    -${{ number_format($sale->platform_fee, 2) }}
                                </td>

                                <td class="text-right">
                                    <span class="font-black text-sm text-emerald-700">
                                        +${{ number_format($sale->seller_earnings, 2) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="pt-4">
                {{ $sales->links() }}
            </div>
        @else
            <div class="text-center py-16 space-y-3">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-zinc-100 text-zinc-400 flex items-center justify-center">
                    <i data-lucide="bar-chart-3" class="w-7 h-7"></i>
                </div>
                <h3 class="text-base font-bold text-zinc-800">Aún no registras ventas en esta categoría</h3>
                <p class="text-xs text-zinc-400 max-w-sm mx-auto">
                    Tus ventas aparecerán aquí detalladas en tiempo real a medida que los usuarios adquieran tus recursos.
                </p>
            </div>
        @endif
    </div>

    <!-- MODAL INTERACTIVO: RECARGAR CRÉDITOS DESDE GANANCIAS -->
    <div 
        x-show="showConvertModal" 
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-sm flex items-center justify-center p-4"
    >
        <div 
            @click.away="showConvertModal = false"
            class="bg-white rounded-[32px] max-w-lg w-full p-6 md:p-8 border border-zinc-200 space-y-6 transform transition-all"
        >
            <div class="flex items-center justify-between pb-4 border-b border-zinc-100">
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-[#8be836]"></span>
                    <h3 class="text-lg font-black text-zinc-950">Recargar Créditos desde Ganancias</h3>
                </div>
                <button type="button" @click="showConvertModal = false" class="p-1.5 rounded-xl text-zinc-400 hover:text-zinc-600 hover:bg-zinc-100 transition-colors" aria-label="Cerrar">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="bg-zinc-50 rounded-2xl p-4 border border-zinc-100 flex items-center justify-between text-xs">
                <div>
                    <span class="text-zinc-400 block font-semibold">Tus Ganancias Disponibles:</span>
                    <strong class="text-base font-black text-zinc-950">${{ number_format($earningsBalance, 2) }}</strong>
                </div>
                <div class="text-right">
                    <span class="text-zinc-400 block font-semibold">Tus Créditos Actuales:</span>
                    <strong class="text-base font-black text-blue-600">${{ number_format($creditsBalance, 2) }}</strong>
                </div>
            </div>

            <form action="{{ route('creator.convert-earnings') }}" method="POST" class="space-y-5">
                @csrf

                <div>
                    <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-2">
                        Monto a Transferir a Créditos ($)
                    </label>

                    <!-- Botones de Selección Rápida -->
                    <div class="grid grid-cols-4 gap-2 mb-3">
                        <button 
                            type="button" 
                            @click="setAmount(5)" 
                            class="py-2 px-3 rounded-xl border border-zinc-200 text-xs font-bold text-zinc-700 hover:border-[#8be836] hover:bg-[#8be836]/10 transition-colors"
                        >
                            $5.00
                        </button>
                        <button 
                            type="button" 
                            @click="setAmount(10)" 
                            class="py-2 px-3 rounded-xl border border-zinc-200 text-xs font-bold text-zinc-700 hover:border-[#8be836] hover:bg-[#8be836]/10 transition-colors"
                        >
                            $10.00
                        </button>
                        <button 
                            type="button" 
                            @click="setAmount(25)" 
                            class="py-2 px-3 rounded-xl border border-zinc-200 text-xs font-bold text-zinc-700 hover:border-[#8be836] hover:bg-[#8be836]/10 transition-colors"
                        >
                            $25.00
                        </button>
                        <button 
                            type="button" 
                            @click="setAmount({{ $earningsBalance }})" 
                            class="py-2 px-3 rounded-xl border border-zinc-200 text-xs font-bold text-zinc-900 bg-zinc-100 hover:border-[#8be836] transition-colors"
                        >
                            Todo (${{ number_format($earningsBalance, 2) }})
                        </button>
                    </div>

                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-zinc-400 font-black text-base">$</span>
                        <input 
                            type="number" 
                            step="0.01" 
                            min="0.50" 
                            max="{{ $earningsBalance }}" 
                            name="amount" 
                            x-model="convertAmount"
                            required
                            class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-3 pl-8 pr-4 text-base font-black text-zinc-900 focus:outline-none focus:ring-2 focus:ring-[#8be836]"
                        >
                    </div>
                    <span class="text-[11px] text-zinc-400 block mt-1.5">
                        Mínimo $0.50. Máximo permitido: ${{ number_format($earningsBalance, 2) }}.
                    </span>
                </div>

                <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-100 text-xs text-emerald-900 space-y-1">
                    <div class="font-bold flex items-center gap-1.5"><i data-lucide="zap" class="w-4 h-4 shrink-0"></i><span>Acreditación Instantánea y Sin Comisión</span></div>
                    <p class="text-[11px] text-emerald-700">
                        El monto se deducirá de tus ganancias y estará listo en tus créditos para comprar inmediatamente.
                    </p>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button 
                        type="button" 
                        @click="showConvertModal = false" 
                        class="px-5 py-2.5 rounded-full border border-zinc-200 text-zinc-600 font-bold text-xs hover:bg-zinc-100 transition-colors"
                    >
                        Cancelar
                    </button>
                    <button 
                        type="submit" 
                        class="px-6 py-2.5 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs transition-transform hover:scale-105"
                    >
                        Confirmar y Transferir a Créditos
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
