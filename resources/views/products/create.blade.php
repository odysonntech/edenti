@extends('layouts.creator')

@section('content')
<div 
    x-data="{
        categories: {{ Js::from($categories) }},
        selectedCategoryId: '{{ old('category_id', $categories->first()->id ?? '') }}',
        selectedSubcategoryId: '{{ old('subcategory_id', '') }}',
        typeLabel: '{{ old('type_label', '') }}',
        libraryPrice: {{ old('price', 25.00) }},
        syncMode: 'manual', // 'manual', 'sum_items', 'divide_library'
        coverPreviewUrl: '',
        mainPreviewUrl: '',
        mainPreviewKind: '',
        items: [
            { id: 1, title: '', type_label: 'Sound', price: 5.00, description: '', previewUrl: '', previewKind: '' }
        ],
        onCoverChange(e) {
            if (this.coverPreviewUrl) URL.revokeObjectURL(this.coverPreviewUrl);
            const file = e.target.files[0];
            this.coverPreviewUrl = file ? URL.createObjectURL(file) : '';
        },
        onMainPreviewChange(e) {
            if (this.mainPreviewUrl) URL.revokeObjectURL(this.mainPreviewUrl);
            const file = e.target.files[0];
            if (!file) { this.mainPreviewUrl = ''; this.mainPreviewKind = ''; return; }
            this.mainPreviewUrl = URL.createObjectURL(file);
            if (file.type.startsWith('video/')) this.mainPreviewKind = 'video';
            else if (file.type.startsWith('image/')) this.mainPreviewKind = 'image';
            else if (file.type.startsWith('audio/')) this.mainPreviewKind = 'audio';
            else this.mainPreviewKind = '';
        },
        onItemPreviewChange(item, e) {
            if (item.previewUrl) URL.revokeObjectURL(item.previewUrl);
            const file = e.target.files[0];
            if (!file) { item.previewUrl = ''; item.previewKind = ''; return; }
            item.previewUrl = URL.createObjectURL(file);
            if (file.type.startsWith('video/')) item.previewKind = 'video';
            else if (file.type.startsWith('image/')) item.previewKind = 'image';
            else if (file.type.startsWith('audio/')) item.previewKind = 'audio';
            else item.previewKind = '';
        },
        addItem() {
            const nextId = this.items.length > 0 ? Math.max(...this.items.map(i => i.id)) + 1 : 1;
            const defaultItemPrice = this.syncMode === 'divide_library' && this.items.length > 0 
                ? parseFloat((this.libraryPrice / (this.items.length + 1)).toFixed(2))
                : 5.00;
            this.items.push({
                id: nextId,
                title: '',
                type_label: this.typeLabel || 'Sound',
                price: defaultItemPrice,
                description: '',
                previewUrl: '',
                previewKind: ''
            });
            if (this.syncMode === 'sum_items') {
                this.calcLibraryFromItems();
            } else if (this.syncMode === 'divide_library') {
                this.calcItemsFromLibrary();
            }
        },
        removeItem(index) {
            if (this.items.length > 1) {
                this.items.splice(index, 1);
                if (this.syncMode === 'sum_items') {
                    this.calcLibraryFromItems();
                } else if (this.syncMode === 'divide_library') {
                    this.calcItemsFromLibrary();
                }
            }
        },
        get itemsSum() {
            return this.items.reduce((acc, it) => acc + (parseFloat(it.price) || 0), 0);
        },
        calcLibraryFromItems(discountPercent = 0) {
            let sum = this.itemsSum;
            if (discountPercent > 0) {
                sum = sum * (1 - (discountPercent / 100));
            }
            this.libraryPrice = parseFloat(Math.max(0, sum).toFixed(2));
        },
        calcItemsFromLibrary() {
            if (this.items.length === 0) return;
            const perItem = Math.max(0, parseFloat(this.libraryPrice || 0) / this.items.length);
            this.items.forEach(it => {
                it.price = parseFloat(perItem.toFixed(2));
            });
        },
        onItemPriceChange() {
            if (this.syncMode === 'sum_items') {
                this.calcLibraryFromItems();
            }
        },
        onLibraryPriceChange() {
            if (this.syncMode === 'divide_library') {
                this.calcItemsFromLibrary();
            }
        },
        get currentSubcategories() {
            const cat = this.categories.find(c => String(c.id) === String(this.selectedCategoryId));
            return cat && cat.subcategories ? cat.subcategories : [];
        },
        onCategoryChange() {
            const subs = this.currentSubcategories;
            if (subs.length > 0) {
                this.selectedSubcategoryId = subs[0].id;
                this.typeLabel = subs[0].name;
            } else {
                this.selectedSubcategoryId = '';
                const cat = this.categories.find(c => String(c.id) === String(this.selectedCategoryId));
                this.typeLabel = cat ? cat.name : '';
            }
        },
        onSubcategoryChange() {
            const sub = this.currentSubcategories.find(s => String(s.id) === String(this.selectedSubcategoryId));
            if (sub) {
                this.typeLabel = sub.name;
            }
        },
        init() {
            if (!this.typeLabel && this.categories.length > 0) {
                this.onCategoryChange();
            }
        }
    }"
    class="bg-white rounded-[32px] p-6 md:p-10 border border-zinc-200/80 "
>
    <div class="mb-8">
        <span class="inline-block px-3 py-1 rounded-full bg-[#8be836]/20 text-[#5a9c1e] text-[11px] font-black uppercase tracking-wider mb-2">
            Panel Creador
        </span>
        <h1 class="text-3xl font-black text-zinc-950 tracking-tight">Publicar Nueva Librería</h1>
        <p class="text-xs text-zinc-500 mt-1">Configura el precio completo de tu librería y el precio individual de cada ítem con sincronización automática bidireccional.</p>
    </div>

    @if ($errors->any())
        <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs space-y-1">
            <span class="font-bold">Por favor corrige los siguientes errores:</span>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('products.store') }}" method="POST" enctype="multipart/form-data" class="space-y-8">
        @csrf

        <!-- SECCIÓN 1: DATOS GENERALES DE LA LIBRERÍA -->
        <div class="space-y-5">
            <h2 class="text-base font-black text-zinc-900 border-b border-zinc-100 pb-2">
                1. Información General de la Librería
            </h2>

            <!-- Título -->
            <div>
                <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">
                    Título de la Librería *
                </label>
                <input 
                    type="text" 
                    name="title" 
                    value="{{ old('title') }}" 
                    placeholder="Ej. Vintage Drum Pack Vol. 1 o Carrusel Minimalista 3D" 
                    required 
                    class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-3 px-4 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-[#8be836]"
                >
            </div>

            <!-- Categoría y Subcategoría Dinámica -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Categoría Principal -->
                <div>
                    <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">
                        Categoría Principal *
                    </label>
                    <select 
                        name="category_id" 
                        x-model="selectedCategoryId" 
                        @change="onCategoryChange()"
                        required 
                        class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-3 px-4 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-[#8be836]"
                    >
                        <template x-for="cat in categories" :key="cat.id">
                            <option :value="cat.id" x-text="cat.name"></option>
                        </template>
                    </select>
                </div>

                <!-- Subcategoría -->
                <div>
                    <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">
                        Subcategoría
                    </label>
                    <select 
                        name="subcategory_id" 
                        x-model="selectedSubcategoryId" 
                        @change="onSubcategoryChange()"
                        class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-3 px-4 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-[#8be836]"
                    >
                        <option value="">-- Sin subcategoría específica --</option>
                        <template x-for="sub in currentSubcategories" :key="sub.id">
                            <option :value="sub.id" x-text="sub.name"></option>
                        </template>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Tipo de Etiqueta / Badge visible -->
                <div>
                    <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">
                        Etiqueta / Tipo de Contenido *
                    </label>
                    <input 
                        type="text" 
                        name="type_label" 
                        x-model="typeLabel"
                        placeholder="Sound, Loops, Plantillas, Carrusel, SFX..." 
                        required 
                        class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-3 px-4 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-[#8be836]"
                    >
                </div>

                <!-- Portada y Preview -->
                <div>
                    <label class="block text-xs font-bold text-zinc-700 mb-1.5">
                        Imagen de Portada * (JPG, PNG, WEBP)
                    </label>
                    <input type="file" name="cover_image" @change="onCoverChange($event)" accept="image/*" required class="file-input file-input-bordered file-input-sm w-full rounded-2xl">
                    <div x-show="coverPreviewUrl" x-cloak class="mt-2.5 flex items-center gap-3 p-2 rounded-xl bg-zinc-50 border border-zinc-200" style="display: none;">
                        <img :src="coverPreviewUrl" alt="Vista previa portada" class="w-16 h-16 rounded-xl object-cover border border-zinc-200 flex-shrink-0">
                        <span class="text-[11px] font-bold text-zinc-500">Vista previa de portada seleccionada</span>
                    </div>
                </div>
            </div>

            <!-- CAJA DE CÁLCULO Y GESTIÓN DE PRECIOS BIDIRECCIONAL -->
            <div class="p-6 rounded-[28px] bg-zinc-50 border border-zinc-200 space-y-4">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 border-b border-zinc-200/80 pb-3">
                    <div>
                        <h3 class="text-xs font-black uppercase tracking-wider text-zinc-950 flex items-center gap-1.5">
                            <i data-lucide="zap" class="w-3.5 h-3.5 text-zinc-900"></i> Calculadora de Precios Bidireccional
                        </h3>
                        <p class="text-[11px] text-zinc-500">
                            Calcula el precio del pack sumando los ítems, o divide el precio de la librería entre todos sus ítems automáticamente.
                        </p>
                    </div>

                    <!-- Modo de sincronización -->
                    <div class="flex items-center gap-2">
                        <span class="text-[11px] font-bold text-zinc-500">Sincronización:</span>
                        <select x-model="syncMode" class="bg-white border border-zinc-200 rounded-xl px-2.5 py-1 text-xs font-bold text-zinc-800 focus:outline-none">
                            <option value="manual">Manual (Libre)</option>
                            <option value="sum_items">Sumar ítems automáticamente</option>
                            <option value="divide_library">Repartir librería automáticamente</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-center">
                    <!-- Input Precio de Librería Completa -->
                    <div class="sm:col-span-5">
                        <label class="block text-xs font-bold text-zinc-800 uppercase tracking-wider mb-1">
                            Precio de la Librería Completa ($ USD) *
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-4 flex items-center font-black text-zinc-400">$</span>
                            <input 
                                type="number" 
                                name="price" 
                                step="0.01" 
                                min="0" 
                                x-model.number="libraryPrice"
                                @input="onLibraryPriceChange()"
                                required 
                                class="w-full bg-white border border-zinc-200 rounded-2xl py-3 pl-8 pr-4 text-base font-black text-zinc-950 focus:outline-none focus:ring-2 focus:ring-[#8be836]"
                            >
                        </div>
                    </div>

                    <!-- Resumen de Suma y Ahorro -->
                    <div class="sm:col-span-7 bg-white p-3.5 rounded-2xl border border-zinc-200 text-xs space-y-1.5">
                        <div class="flex justify-between items-center text-zinc-600">
                            <span>Suma total de ítems individuales:</span>
                            <span class="font-extrabold text-zinc-950" x-text="'$' + itemsSum.toFixed(2)"></span>
                        </div>
                        <div class="flex justify-between items-center text-emerald-600 font-bold">
                            <span>Ahorro al comprar pack completo:</span>
                            <span x-text="'$' + Math.max(0, itemsSum - libraryPrice).toFixed(2)"></span>
                        </div>
                    </div>
                </div>

                <!-- Botones Rápidos de Cálculo Automatizado -->
                <div class="flex flex-wrap items-center gap-2 pt-1">
                    <button 
                        type="button" 
                        @click="calcLibraryFromItems()"
                        class="px-3.5 py-1.5 rounded-full bg-white hover:bg-zinc-100 text-zinc-800 font-bold text-xs border border-zinc-200 transition-all cursor-pointer flex items-center gap-1.5"
                        title="Fija el precio de la librería sumando el precio exacto de todos los ítems"
                    >
                        <i data-lucide="calculator" class="w-3.5 h-3.5"></i> Sumar Ítems → Librería
                    </button>

                    <button 
                        type="button" 
                        @click="calcLibraryFromItems(20)"
                        class="px-3.5 py-1.5 rounded-full bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-bold text-xs border border-emerald-200 transition-all cursor-pointer flex items-center gap-1.5"
                        title="Suma los ítems y aplica un 20% de descuento por llevar el pack completo"
                    >
                        <i data-lucide="tag" class="w-3.5 h-3.5"></i> Sumar con 20% desc. pack
                    </button>

                    <button 
                        type="button" 
                        @click="calcItemsFromLibrary()"
                        class="px-3.5 py-1.5 rounded-full bg-white hover:bg-zinc-100 text-zinc-800 font-bold text-xs border border-zinc-200 transition-all cursor-pointer flex items-center gap-1.5"
                        title="Divide el precio de la librería en partes iguales entre los ítems"
                    >
                        <i data-lucide="divide" class="w-3.5 h-3.5"></i> Dividir Librería → Entre Ítems
                    </button>
                </div>
            </div>

            <!-- Descripción y Demo General -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">
                        Descripción de la Librería
                    </label>
                    <textarea 
                        name="description" 
                        rows="3" 
                        placeholder="Detalla qué incluye esta colección, compatibilidad, BPM, estilo..." 
                        class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-3 px-4 text-xs focus:outline-none focus:ring-2 focus:ring-[#8be836]"
                    >{{ old('description') }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-zinc-700 mb-1.5">
                        Preview / Demo General (Opcional - Audio, Video o Imagen)
                    </label>
                    <input type="file" name="preview_file" @change="onMainPreviewChange($event)" accept="audio/*,video/*,image/*" class="file-input file-input-bordered file-input-sm w-full rounded-2xl">
                    <span class="text-[11px] text-zinc-400 block mt-1">Muestra pública para el visor/reproductor principal (MP3, WAV, OGG, MP4, WEBM, JPG, PNG, WEBP).</span>
                    <div x-show="mainPreviewUrl" x-cloak class="mt-2.5 p-2.5 rounded-xl bg-zinc-50 border border-zinc-200" style="display: none;">
                        <template x-if="mainPreviewKind === 'audio'">
                            <audio controls :src="mainPreviewUrl" class="w-full h-9"></audio>
                        </template>
                        <template x-if="mainPreviewKind === 'video'">
                            <video controls playsinline :src="mainPreviewUrl" class="w-full max-h-48 rounded-xl bg-black"></video>
                        </template>
                        <template x-if="mainPreviewKind === 'image'">
                            <img :src="mainPreviewUrl" alt="Vista previa principal" class="max-h-40 rounded-xl object-contain">
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- SECCIÓN 2: CARGA DINÁMICA DE LOS ÍTEMS DE LA LIBRERÍA -->
        <div class="space-y-4">
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 border-b border-zinc-100 pb-3">
                <div>
                    <h2 class="text-base font-black text-zinc-900">
                        2. Ítems de la Librería con Precio Individual
                    </h2>
                    <p class="text-xs text-zinc-500">Carga cada archivo o sub-paquete (RAR, ZIP, WAV, etc.) y asigna su precio individual para venta por separado.</p>
                </div>
                <button 
                    type="button" 
                    @click="addItem()"
                    class="px-4 py-2 rounded-full bg-zinc-900 hover:bg-black text-white text-xs font-bold flex items-center gap-1.5 transition-colors cursor-pointer"
                >
                    <span class="text-base leading-none">+</span> Agregar Otro Ítem
                </button>
            </div>

            <div class="space-y-4">
                <template x-for="(item, index) in items" :key="item.id">
                    <div class="p-5 rounded-2xl bg-zinc-50/80 border border-zinc-200 relative space-y-4 transition-all">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-black uppercase tracking-wider text-zinc-900 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-full bg-[#8be836] text-zinc-950 font-black text-xs inline-flex items-center justify-center" x-text="index + 1"></span>
                                Ítem <span x-text="index + 1"></span>
                            </span>

                            <button 
                                type="button" 
                                x-show="items.length > 1" 
                                @click="removeItem(index)" 
                                class="text-xs font-bold text-red-500 hover:text-red-700 cursor-pointer inline-flex items-center gap-1"
                            >
                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                <span>Eliminar este ítem</span>
                            </button>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                            <div class="sm:col-span-6">
                                <label class="block text-[11px] font-bold text-zinc-600 mb-1">
                                    Título / Nombre del Ítem *
                                </label>
                                <input 
                                    type="text" 
                                    :name="`items[${index}][title]`" 
                                    x-model="item.title"
                                    placeholder="Ej. Kick Vintage 01, Main Lead Stem, Plantilla PSD" 
                                    required 
                                    class="w-full bg-white border border-zinc-200 rounded-xl py-2 px-3 text-xs font-semibold focus:outline-none focus:ring-1 focus:ring-[#8be836]"
                                >
                            </div>

                            <div class="sm:col-span-3">
                                <label class="block text-[11px] font-bold text-zinc-600 mb-1">
                                    Tipo / Categoría *
                                </label>
                                <input 
                                    type="text" 
                                    :name="`items[${index}][type_label]`" 
                                    x-model="item.type_label"
                                    placeholder="WAV Sample, One-Shot, Stems..." 
                                    required 
                                    class="w-full bg-white border border-zinc-200 rounded-xl py-2 px-3 text-xs font-semibold focus:outline-none focus:ring-1 focus:ring-[#8be836]"
                                >
                            </div>

                            <!-- PRECIO INDIVIDUAL DEL ÍTEM -->
                            <div class="sm:col-span-3">
                                <label class="block text-[11px] font-bold text-zinc-800 mb-1">
                                    Precio Individual ($) *
                                </label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center font-bold text-zinc-400 text-xs">$</span>
                                    <input 
                                        type="number" 
                                        step="0.01" 
                                        min="0"
                                        :name="`items[${index}][price]`" 
                                        x-model.number="item.price"
                                        @input="onItemPriceChange()"
                                        required 
                                        placeholder="0.00"
                                        class="w-full bg-white border border-zinc-200 rounded-xl py-2 pl-7 pr-3 text-xs font-black text-zinc-950 focus:outline-none focus:ring-1 focus:ring-[#8be836]"
                                    >
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <!-- Archivo Protegido del Ítem -->
                            <div>
                                <label class="block text-[11px] font-bold text-zinc-800 mb-1">
                                    Archivo Entregable del Ítem * (ZIP, RAR, WAV, MP3, MP4, PNG, etc.)
                                </label>
                                <input 
                                    type="file" 
                                    :name="`items[${index}][file]`" 
                                    required 
                                    class="file-input file-input-bordered file-input-sm w-full rounded-xl text-xs bg-white"
                                >
                                <span class="text-[10px] text-zinc-400 block mt-1">Archivo que se descargará al comprar el ítem o la librería.</span>
                            </div>

                            <!-- Preescucha o Preview individual opcional -->
                            <div>
                                <label class="block text-[11px] font-bold text-zinc-600 mb-1">
                                    Preview / Demo Individual (Opcional - Audio, Video o Imagen)
                                </label>
                                <input 
                                    type="file" 
                                    :name="`items[${index}][preview_file]`" 
                                    @change="onItemPreviewChange(item, $event)"
                                    accept="audio/*,video/*,image/*"
                                    class="file-input file-input-bordered file-input-sm w-full rounded-xl text-xs bg-white"
                                >
                                <span class="text-[10px] text-zinc-400 block mt-1">Muestra de audio, video o imagen para este ítem.</span>
                                <div x-show="item.previewUrl" x-cloak class="mt-2 p-2 rounded-xl bg-white border border-zinc-200" style="display: none;">
                                    <template x-if="item.previewKind === 'audio'">
                                        <audio controls :src="item.previewUrl" class="w-full h-8"></audio>
                                    </template>
                                    <template x-if="item.previewKind === 'video'">
                                        <video controls playsinline :src="item.previewUrl" class="w-full max-h-36 rounded-lg bg-black"></video>
                                    </template>
                                    <template x-if="item.previewKind === 'image'">
                                        <img :src="item.previewUrl" alt="Vista previa del ítem" class="max-h-28 rounded-lg object-contain">
                                    </template>
                                </div>
                            </div>
                        </div>

                        <div>
                            <input 
                                type="text" 
                                :name="`items[${index}][description]`" 
                                x-model="item.description"
                                placeholder="Notas opcionales del ítem (BPM, Tonalidad, Resolución, etc.)..." 
                                class="w-full bg-white border border-zinc-200 rounded-xl py-1.5 px-3 text-xs focus:outline-none"
                            >
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- Botones de Acción -->
        <div class="flex items-center justify-between pt-6 border-t border-zinc-100">
            <a href="{{ route('home') }}" class="px-6 py-3 rounded-full text-zinc-600 font-bold text-sm hover:bg-zinc-100 transition-colors">
                Cancelar
            </a>
            <button type="submit" class="px-8 py-3.5 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-sm transition-all cursor-pointer">
                Publicar Librería con sus Ítems
            </button>
        </div>
    </form>
</div>
@endsection
