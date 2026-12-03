@extends('layouts.admin')

@section('content')
<div class="space-y-8">
    
    <!-- Encabezado -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-black text-zinc-950 tracking-tight">Gestión de Categorías & Subcategorías</h1>
            <p class="text-xs text-zinc-500 mt-1">Crea, organiza y edita la taxonomía del marketplace para que los creadores clasifiquen sus recursos.</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('admin.index') }}" class="px-4 py-2 rounded-full bg-zinc-100 text-zinc-800 font-bold text-xs hover:bg-zinc-200">
                ← Volver al Panel Admin
            </a>
            <a href="{{ route('admin.products') }}" class="px-4 py-2 rounded-full bg-zinc-900 text-white font-bold text-xs hover:bg-black">
                Moderar Recursos
            </a>
        </div>
    </div>

    <!-- Formularios Rápidos de Creación -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        
        <!-- Crear Categoría -->
        <div class="bg-white rounded-3xl p-6 border border-zinc-200/80 ">
            <div class="flex items-center gap-2 mb-4">
                <span class="w-2.5 h-2.5 rounded-full bg-[#8be836]"></span>
                <h2 class="text-base font-black text-zinc-900 tracking-tight">Nueva Categoría Principal</h2>
            </div>

            <form action="{{ route('admin.categories.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1">Nombre de la Categoría *</label>
                    <input 
                        type="text" 
                        name="name" 
                        required 
                        placeholder="Ej. Fotografía, Plugins, 3D, Audio..." 
                        class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-2.5 px-4 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-[#8be836]"
                    >
                </div>

                <div>
                    <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1">Identificador de Icono (Opcional)</label>
                    <input 
                        type="text" 
                        name="icon" 
                        placeholder="image, sound, video, cube, code..." 
                        class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-2.5 px-4 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-[#8be836]"
                    >
                </div>

                <button type="submit" class="w-full py-2.5 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs transition-all">
                    + Crear Categoría
                </button>
            </form>
        </div>

        <!-- Crear Subcategoría -->
        <div class="bg-white rounded-3xl p-6 border border-zinc-200/80 ">
            <div class="flex items-center gap-2 mb-4">
                <span class="w-2.5 h-2.5 rounded-full bg-sky-500"></span>
                <h2 class="text-base font-black text-zinc-900 tracking-tight">Nueva Subcategoría</h2>
            </div>

            <form action="{{ route('admin.subcategories.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1">Categoría Padre *</label>
                    <select name="category_id" required class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-2.5 px-4 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-[#8be836]">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1">Nombre de la Subcategoría *</label>
                    <input 
                        type="text" 
                        name="name" 
                        required 
                        placeholder="Ej. Plantillas, Carrusel, Post, SFX, Loops..." 
                        class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-2.5 px-4 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-[#8be836]"
                    >
                </div>

                <div>
                    <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1">Descripción Breve (Opcional)</label>
                    <input 
                        type="text" 
                        name="description" 
                        placeholder="Para posts en redes sociales..." 
                        class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-2.5 px-4 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-[#8be836]"
                    >
                </div>

                <button type="submit" class="w-full py-2.5 rounded-full bg-zinc-900 hover:bg-black text-white font-bold text-xs transition-all">
                    + Añadir Subcategoría
                </button>
            </form>
        </div>

    </div>

    <!-- Lista de Categorías y sus Subcategorías -->
    <div class="space-y-6">
        <h2 class="text-xl font-black text-zinc-900 tracking-tight">Estructura Actual del Catálogo ({{ $categories->count() }} Categorías)</h2>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start">
            @foreach($categories as $category)
                <div 
                    x-data="{ editCat: false, catName: '{{ addslashes($category->name) }}' }"
                    class="bg-white rounded-3xl p-6 border border-zinc-200/80 space-y-4"
                >
                    <!-- Cabecera de Categoría -->
                    <div class="flex items-center justify-between border-b border-zinc-100 pb-3">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-2xl bg-zinc-100 flex items-center justify-center font-black text-sm text-zinc-800">
                                {{ strtoupper(substr($category->name, 0, 2)) }}
                            </div>
                            <div>
                                <h3 class="font-black text-base text-zinc-900" x-show="!editCat">{{ $category->name }}</h3>
                                
                                <form 
                                    x-show="editCat" 
                                    action="{{ route('admin.categories.update', $category) }}" 
                                    method="POST" 
                                    class="flex items-center gap-2"
                                    style="display: none;"
                                >
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="name" x-model="catName" class="text-xs bg-zinc-50 border border-zinc-300 rounded-lg px-2 py-1 font-bold" required>
                                    <button type="submit" class="text-xs bg-[#8be836] font-bold px-2 py-1 rounded-lg">Guardar</button>
                                    <button type="button" @click="editCat = false" class="p-1 text-zinc-400 hover:text-zinc-600 inline-flex items-center justify-center" title="Cancelar"><i data-lucide="x" class="w-3.5 h-3.5"></i></button>
                                </form>

                                <span class="text-[11px] text-zinc-400 font-semibold block">
                                    Slug: /{{ $category->slug }} • {{ $category->products_count }} recursos publicados
                                </span>
                            </div>
                        </div>

                        <!-- Acciones Categoría -->
                        <div class="flex items-center gap-1">
                            <button type="button" @click="editCat = !editCat" class="p-1.5 rounded-lg hover:bg-zinc-100 text-zinc-500 inline-flex items-center justify-center" title="Editar">
                                <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                            </button>
                            <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" onsubmit="return confirm('¿Estás seguro de eliminar esta categoría y todas sus subcategorías?');" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-1.5 rounded-lg hover:bg-red-50 text-red-500 inline-flex items-center justify-center" title="Eliminar">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Subcategorías Asociadas -->
                    <div>
                        <div class="text-[11px] font-bold text-zinc-400 uppercase tracking-wider mb-2">
                            Subcategorías ({{ $category->subcategories->count() }}):
                        </div>

                        @if($category->subcategories->count() > 0)
                            <div class="space-y-1.5">
                                @foreach($category->subcategories as $sub)
                                    <div 
                                        x-data="{ editSub: false, subName: '{{ addslashes($sub->name) }}' }"
                                        class="p-2.5 rounded-2xl bg-zinc-50 border border-zinc-100 flex items-center justify-between text-xs"
                                    >
                                        <div class="min-w-0 flex-1">
                                            <div x-show="!editSub" class="flex items-center gap-2">
                                                <span class="font-bold text-zinc-800">{{ $sub->name }}</span>
                                                <span class="text-[10px] text-zinc-400">({{ $sub->products_count }} items)</span>
                                            </div>

                                            <form 
                                                x-show="editSub" 
                                                action="{{ route('admin.subcategories.update', $sub) }}" 
                                                method="POST" 
                                                class="flex items-center gap-2"
                                                style="display: none;"
                                            >
                                                @csrf
                                                @method('PUT')
                                                <input type="text" name="name" x-model="subName" class="text-xs bg-white border border-zinc-300 rounded-lg px-2 py-1 font-semibold" required>
                                                <button type="submit" class="text-xs bg-zinc-900 text-white font-bold px-2 py-1 rounded-lg">OK</button>
                                                <button type="button" @click="editSub = false" class="p-1 text-zinc-400 hover:text-zinc-600 inline-flex items-center justify-center" title="Cancelar"><i data-lucide="x" class="w-3.5 h-3.5"></i></button>
                                            </form>
                                        </div>

                                        <div class="flex items-center gap-1 flex-shrink-0">
                                            <button type="button" @click="editSub = !editSub" class="text-zinc-400 hover:text-zinc-700 p-1 inline-flex items-center justify-center" title="Editar">
                                                <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                            </button>
                                            <form action="{{ route('admin.subcategories.destroy', $sub) }}" method="POST" onsubmit="return confirm('¿Eliminar subcategoría?');" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-400 hover:text-red-600 p-1 inline-flex items-center justify-center" title="Eliminar">
                                                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-xs text-zinc-400 italic">No hay subcategorías asignadas a esta categoría.</p>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

</div>
@endsection
