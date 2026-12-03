@extends('layouts.admin')

@section('content')
<div class="space-y-8">
    
    <!-- Encabezado -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-black text-zinc-950 tracking-tight">Gestión de Descuentos & Ofertas (Admin)</h1>
            <p class="text-xs text-zinc-500 mt-1">Crea campañas de descuento automáticas globales o por categoría y supervisa las ofertas de todos los creadores.</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('admin.categories') }}" class="px-4 py-2 rounded-full bg-zinc-100 text-zinc-800 font-bold text-xs hover:bg-zinc-200">
                Categorías & Subcategorías
            </a>
            <a href="{{ route('admin.index') }}" class="px-4 py-2 rounded-full bg-zinc-900 text-white font-bold text-xs hover:bg-black">
                ← Panel Admin
            </a>
        </div>
    </div>

    <!-- Formulario para Crear Descuento Global de la Plataforma -->
    <div 
        x-data="{ 
            discountType: 'percentage',
            selectedProductId: '',
            products: @js($products->map(fn($p) => ['id' => $p->id, 'title' => $p->title, 'items' => $p->items->map(fn($i) => ['id' => $i->id, 'title' => $i->title, 'price' => (float)$i->price])])),
            get availableItems() {
                const prod = this.products.find(p => p.id == this.selectedProductId);
                return prod ? prod.items : [];
            }
        }" 
        class="bg-white rounded-3xl p-6 md:p-8 border border-zinc-200/80"
    >
        <div class="flex items-center gap-2 mb-6">
            <span class="w-3 h-3 rounded-full bg-[#8be836]"></span>
            <h2 class="text-lg font-black text-zinc-900 tracking-tight">Crear Descuento Global o Específico</h2>
        </div>

        <form action="{{ route('admin.discounts.store') }}" method="POST" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <!-- Nombre -->
                <div>
                    <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">
                        Nombre de la Campaña *
                    </label>
                    <input 
                        type="text" 
                        name="name" 
                        value="{{ old('name') }}"
                        required
                        placeholder="Ej. Campaña Black Friday 2026" 
                        class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-3 px-4 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-[#8be836]"
                    >
                </div>

                <!-- Alcance por Categoría -->
                <div>
                    <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">
                        Categoría Aplicable
                    </label>
                    <select name="category_id" class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-3 px-4 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-[#8be836]">
                        <option value="">Cualquier Categoría (Global)</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Librería Específica (Opcional) -->
                <div>
                    <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">
                        Librería (Opcional)
                    </label>
                    <select 
                        name="product_id" 
                        x-model="selectedProductId" 
                        class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-3 px-4 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-[#8be836]"
                    >
                        <option value="">Todas las librerías</option>
                        @foreach($products as $prod)
                            <option value="{{ $prod->id }}">{{ $prod->title }} (${{ $prod->price }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Ítem y Ámbito de Aplicación -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 p-4 rounded-2xl bg-zinc-50 border border-zinc-200/80">
                <div>
                    <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">
                        Ítem Específico (Opcional)
                    </label>
                    <select 
                        name="product_item_id" 
                        :disabled="!selectedProductId || availableItems.length === 0"
                        class="w-full bg-white border border-zinc-200 rounded-xl py-2 px-3 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#8be836] disabled:opacity-50"
                    >
                        <option value="">Cualquier ítem o toda la librería</option>
                        <template x-for="item in availableItems" :key="item.id">
                            <option :value="item.id" x-text="item.title + ' ($' + item.price + ')'"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">
                        Ámbito de Aplicación
                    </label>
                    <select name="applies_to" class="w-full bg-white border border-zinc-200 rounded-xl py-2 px-3 text-xs font-bold text-zinc-800 focus:outline-none focus:ring-2 focus:ring-[#8be836]">
                        <option value="all">Pack completo e Ítems individuales</option>
                        <option value="library_only">Solo Librería completa (Pack)</option>
                        <option value="items_only">Solo Ítems individuales</option>
                    </select>
                </div>
            </div>

            <!-- Valores -->
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 p-5 rounded-2xl bg-zinc-50 border border-zinc-200/80">
                <div>
                    <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">Tipo *</label>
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
                            placeholder="Ej. 15" 
                            class="w-full bg-white border border-zinc-200 rounded-xl py-2 pl-8 pr-3 text-sm font-black focus:outline-none focus:ring-2 focus:ring-[#8be836]"
                        >
                    </div>
                </div>

                <div x-show="discountType === 'percentage'">
                    <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">
                        Tope Máximo ($)
                    </label>
                    <input 
                        type="number" 
                        name="max_discount" 
                        step="0.01" 
                        placeholder="Ej. 25.00" 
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
                        placeholder="Ej. 10.00" 
                        class="w-full bg-white border border-zinc-200 rounded-xl py-2 px-3 text-sm font-semibold"
                    >
                </div>
            </div>

            <!-- Fechas y Límites -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="p-5 rounded-2xl bg-zinc-50 border border-zinc-200/80 grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold text-zinc-600 mb-1">Fecha Inicio</label>
                        <input type="datetime-local" name="starts_at" class="w-full bg-white border border-zinc-200 rounded-xl py-2 px-3 text-xs font-semibold">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-zinc-600 mb-1">Fecha Expiración</label>
                        <input type="datetime-local" name="expires_at" class="w-full bg-white border border-zinc-200 rounded-xl py-2 px-3 text-xs font-semibold">
                    </div>
                </div>

                <div class="p-5 rounded-2xl bg-zinc-50 border border-zinc-200/80 grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold text-zinc-600 mb-1">Límite Global de Usos</label>
                        <input type="number" name="usage_limit" min="1" placeholder="Ilimitado" class="w-full bg-white border border-zinc-200 rounded-xl py-2 px-3 text-xs font-semibold">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-zinc-600 mb-1">Usos por Usuario</label>
                        <input type="number" name="usage_limit_per_user" min="1" placeholder="Ilimitado" class="w-full bg-white border border-zinc-200 rounded-xl py-2 px-3 text-xs font-semibold">
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-8 py-3 rounded-full bg-zinc-950 hover:bg-black text-white font-black text-sm transition-all cursor-pointer">
                    + Activar Descuento Oficial
                </button>
            </div>
        </form>
    </div>

    <!-- Lista de Todos los Descuentos -->
    <div class="bg-white rounded-3xl p-6 md:p-8 border border-zinc-200/80 space-y-4">
        <h2 class="text-xl font-black text-zinc-900 tracking-tight">Todos los Descuentos en la Plataforma ({{ $discounts->total() }})</h2>

        <div class="overflow-x-auto">
            <table class="table w-full text-sm">
                <thead>
                    <tr class="border-b border-zinc-200 text-zinc-400 text-xs">
                        <th>Campaña</th>
                        <th>Creador</th>
                        <th>Descuento</th>
                        <th>Alcance</th>
                        <th>Aplicaciones</th>
                        <th>Vigencia</th>
                        <th>Estado</th>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($discounts as $discount)
                        <tr class="border-b border-zinc-100 hover:bg-zinc-50">
                            <td>
                                <span class="font-bold text-sm text-zinc-900 block">
                                    {{ $discount->name }}
                                </span>
                                <span class="inline-block mt-0.5 text-[10px] font-black px-2 py-0.5 rounded-full bg-[#8be836]/20 text-zinc-900 border border-[#8be836]/40">
                                    Automático
                                </span>
                            </td>

                            <td class="text-xs">
                                <span class="font-bold text-zinc-900 block">{{ $discount->user->name }}</span>
                                @if($discount->user->isAdmin())
                                    <span class="text-[10px] text-zinc-400 inline-flex items-center gap-1"><i data-lucide="star" class="w-3 h-3 text-amber-500"></i><span>ADMIN</span></span>
                                @else
                                    <span class="text-[10px] text-zinc-400">VENDEDOR</span>
                                @endif
                            </td>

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

                            <td class="text-xs text-zinc-600">
                                <span class="font-bold text-zinc-800">{{ $discount->target_label }}</span>
                            </td>

                            <td class="text-xs">
                                <span class="font-bold text-zinc-900">{{ $discount->times_used }}</span>
                                <span class="text-zinc-400">/ {{ $discount->usage_limit ?? '∞' }}</span>
                            </td>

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

                            <td>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $discount->status_badge_class }}">
                                    {{ $discount->status_label }}
                                </span>
                            </td>

                            <td class="text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <form action="{{ route('seller.discounts.toggle', $discount) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded-xl text-xs font-bold cursor-pointer {{ $discount->is_active ? 'bg-zinc-100 hover:bg-zinc-200 text-zinc-700' : 'bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950' }}">
                                            {{ $discount->is_active ? 'Pausar' : 'Activar' }}
                                        </button>
                                    </form>
                                    <form action="{{ route('seller.discounts.destroy', $discount) }}" method="POST" onsubmit="return confirm('¿Eliminar este descuento?');" class="inline">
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
                            <td colspan="8" class="text-center py-8 text-zinc-400 text-sm">
                                No hay descuentos registrados en el sistema todavía.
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
