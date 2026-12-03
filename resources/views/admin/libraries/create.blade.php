@extends('layouts.admin')

@section('content')
<div 
    x-data="{
        categories: {{ Js::from($categories) }},
        selectedCategoryId: '{{ old('category_id', $categories->first()->id ?? '') }}',
        selectedSubcategoryId: '{{ old('subcategory_id', '') }}',
        typeLabel: '{{ old('type_label', 'Sound') }}',
        libraryPrice: {{ old('price', 30.00) }},
        items: [
            { id: 1, title: '', type_label: 'Sound', price: 6.00 }
        ],
        addItem() {
            const nextId = this.items.length > 0 ? Math.max(...this.items.map(i => i.id)) + 1 : 1;
            this.items.push({
                id: nextId,
                title: '',
                type_label: this.typeLabel || 'Sound',
                price: 6.00
            });
        },
        removeItem(index) {
            if (this.items.length > 1) {
                this.items.splice(index, 1);
            }
        },
        get itemsSum() {
            return this.items.reduce((acc, it) => acc + (parseFloat(it.price) || 0), 0);
        },
        calcLibraryFromItems() {
            this.libraryPrice = parseFloat(this.itemsSum.toFixed(2));
        },
        calcItemsFromLibrary() {
            if (this.items.length === 0) return;
            const perItem = Math.max(0, parseFloat(this.libraryPrice || 0) / this.items.length);
            this.items.forEach(it => {
                it.price = parseFloat(perItem.toFixed(2));
            });
        },
        get currentSubcategories() {
            const cat = this.categories.find(c => String(c.id) === String(this.selectedCategoryId));
            return cat && cat.subcategories ? cat.subcategories : [];
        }
    }"
    class="bg-white rounded-[32px] p-6 md:p-10 border border-zinc-200/80 space-y-6"
>
    <div>
        <a href="{{ route('admin.libraries.index') }}" class="text-xs font-bold text-zinc-500 hover:text-zinc-950 inline-flex items-center gap-1 mb-2">
            ← Volver a Lista de Librerías
        </a>
        <h1 class="text-3xl font-black text-zinc-950 tracking-tight">Crear Librería desde Panel Admin</h1>
        <p class="text-xs text-zinc-500 mt-1">Configura el precio completo de la librería y el precio individual de cada ítem con cálculo automático.</p>
    </div>

    @if ($errors->any())
        <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs space-y-1">
            <span class="font-bold">Corrige los errores del formulario:</span>
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.libraries.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf

        <!-- Asignación de Usuario y Estado Inicial -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-4 rounded-2xl bg-zinc-50 border border-zinc-200">
            <div>
                <label class="block text-xs font-bold text-zinc-700 mb-1">Usuario Propietario / Creador *</label>
                <select name="user_id" required class="w-full bg-white border border-zinc-200 rounded-xl px-3 py-2 text-xs font-semibold focus:outline-none">
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" {{ $user->id === auth()->id() ? 'selected' : '' }}>
                            {{ $user->name }} ({{ $user->email }}) [{{ $user->role }}]
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-zinc-700 mb-1">Estado Inicial *</label>
                <select name="status" required class="w-full bg-white border border-zinc-200 rounded-xl px-3 py-2 text-xs font-semibold focus:outline-none">
                    <option value="published">Publicada (Activa de inmediato)</option>
                    <option value="hidden">Oculta (Borrador / Privada)</option>
                    <option value="blocked">Bloqueada por Moderación</option>
                </select>
            </div>
        </div>

        <!-- Título -->
        <div>
            <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">Título de la Librería *</label>
            <input type="text" name="title" value="{{ old('title') }}" required placeholder="Ej. Official Master Drums 2026" class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-3 px-4 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-[#8be836]">
        </div>

        <!-- Categoría, Tipo y Precios -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">Categoría *</label>
                <select name="category_id" x-model="selectedCategoryId" required class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-3 px-4 text-sm font-semibold focus:outline-none">
                    <template x-for="cat in categories" :key="cat.id">
                        <option :value="cat.id" x-text="cat.name"></option>
                    </template>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">Tipo de Etiqueta *</label>
                <input type="text" name="type_label" x-model="typeLabel" required class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-3 px-4 text-sm font-semibold focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">Precio Librería ($ USD) *</label>
                <input type="number" name="price" step="0.01" min="0" x-model.number="libraryPrice" required class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-3 px-4 text-sm font-black text-zinc-950 focus:outline-none">
            </div>
        </div>

        <!-- Barra de Cálculo Automático -->
        <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="text-zinc-600">
                <span>Suma total de ítems: <strong class="text-zinc-900" x-text="'$' + itemsSum.toFixed(2)"></strong></span>
                <span class="ml-2 text-emerald-600 font-bold" x-show="itemsSum > libraryPrice" x-text="'(Ahorro pack: $' + (itemsSum - libraryPrice).toFixed(2) + ')'"></span>
            </div>

            <div class="flex items-center gap-2">
                <button type="button" @click="calcLibraryFromItems()" class="px-3 py-1.5 bg-white border border-zinc-200 hover:bg-zinc-100 rounded-xl font-bold text-xs cursor-pointer inline-flex items-center gap-1.5">
                    <i data-lucide="zap" class="w-3.5 h-3.5"></i>
                    <span>Sumar Ítems → Librería</span>
                </button>
                <button type="button" @click="calcItemsFromLibrary()" class="px-3 py-1.5 bg-white border border-zinc-200 hover:bg-zinc-100 rounded-xl font-bold text-xs cursor-pointer inline-flex items-center gap-1.5">
                    <i data-lucide="zap" class="w-3.5 h-3.5"></i>
                    <span>Dividir Librería → Ítems</span>
                </button>
            </div>
        </div>

        <!-- Portada y Preview Principal -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-zinc-700 mb-1">Imagen de Portada * (JPG, PNG, WEBP)</label>
                <input type="file" name="cover_image" accept="image/*" required class="file-input file-input-bordered file-input-sm w-full rounded-xl">
            </div>
            <div>
                <label class="block text-xs font-bold text-zinc-700 mb-1">Preview / Demo Principal (Opcional - Audio, Video o Imagen)</label>
                <input type="file" name="preview_file" accept="audio/*,video/*,image/*" class="file-input file-input-bordered file-input-sm w-full rounded-xl">
            </div>
        </div>

        <!-- Carga de Ítems de la Librería -->
        <div class="space-y-4 pt-4 border-t border-zinc-100">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-black text-zinc-950 uppercase tracking-wider">Ítems de la Librería con Precio Individual *</h3>
                    <p class="text-xs text-zinc-500">Asigna título, tipo, precio individual y archivo para cada ítem.</p>
                </div>
                <button type="button" @click="addItem()" class="px-4 py-2 rounded-full bg-zinc-900 hover:bg-black text-white text-xs font-bold cursor-pointer">
                    + Añadir Ítem
                </button>
            </div>

            <div class="space-y-3">
                <template x-for="(item, index) in items" :key="item.id">
                    <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-xs text-zinc-700" x-text="'Ítem #' + (index + 1)"></span>
                            <button type="button" x-show="items.length > 1" @click="removeItem(index)" class="text-xs text-red-500 font-bold hover:underline cursor-pointer inline-flex items-center gap-1"><i data-lucide="x" class="w-3.5 h-3.5"></i><span>Eliminar</span></button>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                            <div class="sm:col-span-5">
                                <input type="text" :name="`items[${index}][title]`" x-model="item.title" placeholder="Título del ítem" required class="w-full bg-white border border-zinc-200 rounded-xl px-3 py-2 text-xs font-semibold">
                            </div>
                            <div class="sm:col-span-3">
                                <input type="text" :name="`items[${index}][type_label]`" x-model="item.type_label" placeholder="Tipo (Sound, Loop...)" required class="w-full bg-white border border-zinc-200 rounded-xl px-3 py-2 text-xs font-semibold">
                            </div>
                            <div class="sm:col-span-4">
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center text-zinc-400 font-bold text-xs">$</span>
                                    <input type="number" step="0.01" min="0" :name="`items[${index}][price]`" x-model.number="item.price" placeholder="Precio ($)" required class="w-full bg-white border border-zinc-200 rounded-xl py-2 pl-6 pr-2 text-xs font-black">
                                </div>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold text-zinc-700 mb-1">Archivo Entregable *</label>
                                <input type="file" :name="`items[${index}][file]`" required class="file-input file-input-bordered file-input-sm w-full rounded-xl text-xs bg-white">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-zinc-600 mb-1">Preview Individual (Opcional - Audio, Video o Imagen)</label>
                                <input type="file" :name="`items[${index}][preview_file]`" accept="audio/*,video/*,image/*" class="file-input file-input-bordered file-input-sm w-full rounded-xl text-xs bg-white">
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-4 border-t border-zinc-100">
            <a href="{{ route('admin.libraries.index') }}" class="px-6 py-3 rounded-full text-zinc-600 font-bold text-xs">Cancelar</a>
            <button type="submit" class="px-8 py-3 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs cursor-pointer">
                Crear y Guardar Librería
            </button>
        </div>
    </form>
</div>
@endsection
