@extends('layouts.creator')

@section('content')
<div class="space-y-8">
    
    <!-- Encabezado -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-black text-zinc-950 tracking-tight">Mis Descuentos & Ofertas</h1>
            <p class="text-xs text-zinc-500 mt-1">Configura ofertas automáticas para tus librerías e ítems. El precio rebajado se muestra y aplica directamente sin códigos.</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('creator.libraries') }}" class="px-4 py-2 rounded-full bg-zinc-100 text-zinc-800 font-bold text-xs hover:bg-zinc-200 transition-colors inline-flex items-center gap-1.5">
                <i data-lucide="package" class="w-3.5 h-3.5"></i>
                <span>Mis Librerías</span>
            </a>
            <a href="{{ route('products.create') }}" class="px-4 py-2 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-bold text-xs transition-all">
                + Crear Nueva Librería
            </a>
        </div>
    </div>

    <!-- Formulario para Crear Descuento Automático -->
    <div 
        x-data="{ 
            discountType: 'percentage',
            selectedProductId: '',
            products: @js($myProducts->map(fn($p) => ['id' => $p->id, 'title' => $p->title, 'items' => $p->items->map(fn($i) => ['id' => $i->id, 'title' => $i->title, 'price' => (float)$i->price])])),
            get availableItems() {
                const prod = this.products.find(p => p.id == this.selectedProductId);
                return prod ? prod.items : [];
            }
        }" 
        class="bg-white rounded-3xl p-6 md:p-8 border border-zinc-200/80"
    >
        <div class="flex items-center gap-2 mb-6">
            <span class="w-3 h-3 rounded-full bg-[#8be836]"></span>
            <h2 class="text-lg font-black text-zinc-900 tracking-tight">Crear Nuevo Descuento Automático</h2>
        </div>

        <form action="{{ route('seller.discounts.store') }}" method="POST" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <!-- Nombre de la Oferta / Campaña -->
                <div>
                    <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">
                        Nombre del Descuento *
                    </label>
                    <input 
                        type="text" 
                        name="name" 
                        value="{{ old('name') }}"
                        required 
                        placeholder="Ej. Oferta de Lanzamiento 20%" 
                        class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-3 px-4 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-[#8be836]"
                    >
                    <span class="text-[11px] text-zinc-400 block mt-1">Se mostrará como etiqueta de oferta en el marketplace.</span>
                </div>

                <!-- Recurso / Librería -->
                <div>
                    <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">
                        Librería
                    </label>
                    <select 
                        name="product_id" 
                        x-model="selectedProductId" 
                        class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-3 px-4 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-[#8be836]"
                    >
                        <option value="">Todas mis librerías</option>
                        @foreach($myProducts as $prod)
                            <option value="{{ $prod->id }}">{{ $prod->title }} (${{ $prod->price }})</option>
                        @endforeach
                    </select>
                </div>

                <!-- Ítem Específico (Opcional) -->
                <div>
                    <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">
                        Ítem Específico (Opcional)
                    </label>
                    <select 
                        name="product_item_id" 
                        :disabled="!selectedProductId || availableItems.length === 0"
                        class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-3 px-4 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-[#8be836] disabled:opacity-50"
                    >
                        <option value="">Cualquier ítem o toda la librería</option>
                        <template x-for="item in availableItems" :key="item.id">
                            <option :value="item.id" x-text="item.title + ' ($' + item.price + ')'"></option>
                        </template>
                    </select>
                </div>
            </div>

            <!-- Alcance de Compra -->
            <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200/80 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                <div>
                    <span class="text-xs font-bold text-zinc-800 uppercase tracking-wider block">Ámbito de Aplicación</span>
                    <span class="text-xs text-zinc-500">¿A qué tipo de compra se aplicará automáticamente este descuento?</span>
                </div>
                <select name="applies_to" class="bg-white border border-zinc-200 rounded-xl py-2 px-3 text-xs font-bold text-zinc-800 focus:outline-none focus:ring-2 focus:ring-[#8be836]">
                    <option value="all">Pack completo e Ítems individuales</option>
                    <option value="library_only">Solo Librería completa (Pack)</option>
                    <option value="items_only">Solo Ítems individuales</option>
                </select>
            </div>

            <!-- Tipo y Valor del Descuento -->
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 p-5 rounded-2xl bg-zinc-50 border border-zinc-200/80">
                <div>
                    <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">Tipo de Descuento *</label>
                    <select name="type" x-model="discountType" required class="w-full bg-white border border-zinc-200 rounded-xl py-2 px-3 text-sm font-bold">
                        <option value="percentage">Porcentaje (%)</option>
                        <option value="fixed">Monto Fijo ($)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">
                        Valor del Descuento *
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center font-bold text-zinc-400" x-text="discountType === 'percentage' ? '%' : '$'"></span>
                        <input 
                            type="number" 
                            name="value" 
                            step="0.01" 
                            min="0.01" 
                            :max="discountType === 'percentage' ? 100 : null"
                            required 
                            placeholder="Ej. 20" 
                            class="w-full bg-white border border-zinc-200 rounded-xl py-2 pl-8 pr-3 text-sm font-black focus:outline-none focus:ring-2 focus:ring-[#8be836]"
                        >
                    </div>
                </div>

                <div x-show="discountType === 'percentage'">
                    <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">
                        Tope Máximo Descuento ($)
                    </label>
                    <input 
                        type="number" 
                        name="max_discount" 
                        step="0.01" 
                        placeholder="Opcional. Ej. 15.00" 
                        class="w-full bg-white border border-zinc-200 rounded-xl py-2 px-3 text-sm font-semibold"
                    >
                </div>

                <div>
                    <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">
                        Precio Mínimo ($)
                    </label>
                    <input 
                        type="number" 
                        name="min_spend" 
                        step="0.01" 
                        placeholder="Opcional. Ej. 20.00" 
                        class="w-full bg-white border border-zinc-200 rounded-xl py-2 px-3 text-sm font-semibold"
                    >
                </div>
            </div>

            <!-- Opciones Avanzadas: Programación y Límites -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2">
                <!-- Programación de Fechas -->
                <div class="p-5 rounded-2xl bg-zinc-50 border border-zinc-200/80 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-zinc-800 uppercase tracking-wider">Programación de Fechas</span>
                        <span class="text-[11px] text-zinc-400">Inicio y Vencimiento</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-zinc-600 mb-1">Fecha de Inicio (Opcional)</label>
                            <input type="datetime-local" name="starts_at" class="w-full bg-white border border-zinc-200 rounded-xl py-2 px-3 text-xs font-semibold">
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-zinc-600 mb-1">Fecha de Vencimiento (Opcional)</label>
                            <input type="datetime-local" name="expires_at" class="w-full bg-white border border-zinc-200 rounded-xl py-2 px-3 text-xs font-semibold">
                        </div>
                    </div>
                </div>

                <!-- Límites de Uso -->
                <div class="p-5 rounded-2xl bg-zinc-50 border border-zinc-200/80 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-zinc-800 uppercase tracking-wider">Límites de Oferta</span>
                        <span class="text-[11px] text-zinc-400">Opcional</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-zinc-600 mb-1">Usos Totales Permitidos</label>
                            <input type="number" name="usage_limit" min="1" placeholder="Ilimitado si vacío" class="w-full bg-white border border-zinc-200 rounded-xl py-2 px-3 text-xs font-semibold">
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-zinc-600 mb-1">Usos por Usuario</label>
                            <input type="number" name="usage_limit_per_user" min="1" placeholder="Ilimitado si vacío" class="w-full bg-white border border-zinc-200 rounded-xl py-2 px-3 text-xs font-semibold">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Botón de Envío -->
            <div class="flex items-center justify-end pt-2">
                <button type="submit" class="px-8 py-3 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-sm transition-all cursor-pointer">
                    + Activar Descuento
                </button>
            </div>
        </form>
    </div>

    <!-- Lista de Descuentos Creados -->
    <div class="bg-white rounded-3xl p-6 md:p-8 border border-zinc-200/80 space-y-4">
        <h2 class="text-xl font-black text-zinc-900 tracking-tight">Historial de Descuentos ({{ $discounts->total() }})</h2>

        <div class="overflow-x-auto">
            <table class="table w-full text-sm">
                <thead>
                    <tr class="border-b border-zinc-200 text-zinc-400 text-xs">
                        <th>Campaña / Oferta</th>
                        <th>Descuento</th>
                        <th>Aplica a</th>
                        <th>Aplicaciones</th>
                        <th>Vigencia</th>
                        <th>Estado</th>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($discounts as $discount)
                        <tr class="border-b border-zinc-100 hover:bg-zinc-50">
                            <!-- Nombre -->
                            <td>
                                <span class="font-bold text-sm text-zinc-900 block">
                                    {{ $discount->name }}
                                </span>
                                <span class="inline-block mt-0.5 text-[10px] font-black px-2 py-0.5 rounded-full bg-[#8be836]/20 text-zinc-900 border border-[#8be836]/40">
                                    Automático
                                </span>
                            </td>

                            <!-- Valor -->
                            <td class="font-extrabold text-zinc-900">
                                @if($discount->type === 'percentage')
                                    {{ number_format($discount->value, 0) }}% OFF
                                    @if($discount->max_discount)
                                        <span class="block text-[10px] text-zinc-400 font-normal">Máx: ${{ $discount->max_discount }}</span>
                                    @endif
                                @else
                                    ${{ number_format($discount->value, 2) }} OFF
                                @endif
                            </td>

                            <!-- Alcance -->
                            <td class="text-xs text-zinc-600">
                                <span class="font-bold text-zinc-800">{{ $discount->target_label }}</span>
                            </td>

                            <!-- Usos -->
                            <td class="text-xs">
                                <span class="font-bold text-zinc-900">{{ $discount->times_used }}</span>
                                <span class="text-zinc-400">/ {{ $discount->usage_limit ?? '∞' }}</span>
                            </td>

                            <!-- Fechas -->
                            <td class="text-[11px] text-zinc-500">
                                @if($discount->starts_at)
                                    <div>Desde: {{ $discount->starts_at->format('d/m/Y') }}</div>
                                @endif
                                @if($discount->expires_at)
                                    <div>Hasta: {{ $discount->expires_at->format('d/m/Y') }}</div>
                                @endif
                                @if(!$discount->starts_at && !$discount->expires_at)
                                    <span class="text-zinc-400">Sin límite</span>
                                @endif
                            </td>

                            <!-- Estado Badge -->
                            <td>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $discount->status_badge_class }}">
                                    {{ $discount->status_label }}
                                </span>
                            </td>

                            <!-- Acciones -->
                            <td class="text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <form action="{{ route('seller.discounts.toggle', $discount) }}" method="POST" class="inline">
                                        @csrf
                                        <button 
                                            type="submit" 
                                            class="px-2.5 py-1 rounded-xl text-xs font-bold cursor-pointer {{ $discount->is_active ? 'bg-zinc-100 hover:bg-zinc-200 text-zinc-700' : 'bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950' }}"
                                            title="{{ $discount->is_active ? 'Pausar descuento' : 'Activar descuento' }}"
                                        >
                                            {{ $discount->is_active ? 'Pausar' : 'Activar' }}
                                        </button>
                                    </form>

                                    <form action="{{ route('seller.discounts.destroy', $discount) }}" method="POST" onsubmit="return confirm('¿Eliminar descuento definitivamente?');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 rounded-lg text-red-400 hover:text-red-600 hover:bg-red-50 inline-flex items-center justify-center cursor-pointer" title="Eliminar">
                                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-8 text-zinc-400 text-sm">
                                Aún no has creado descuentos automáticos para tus recursos.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $discounts->links() }}
        </div>
    </div>

</div>
@endsection
