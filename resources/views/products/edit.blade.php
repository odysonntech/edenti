@extends('layouts.creator')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="bg-white rounded-[32px] p-6 md:p-8 border border-zinc-200/80">
        <div class="flex items-center justify-between gap-4 flex-wrap mb-6">
            <div>
                <a href="{{ route('creator.libraries') }}" class="text-xs font-bold text-zinc-500 hover:text-zinc-950 inline-flex items-center gap-1 mb-2">
                    ← {{ __('Volver a Mis Librerías') }}
                </a>
                <h1 class="text-2xl font-black text-zinc-950 tracking-tight">{{ __('Editar Librería') }}</h1>
                <p class="text-xs text-zinc-500 mt-0.5">{{ __('Actualiza el título, precio, categoría, portada o vista previa de tu librería.') }}</p>
            </div>
            <a href="{{ route('products.items.manage', $product) }}" class="px-4 py-2 rounded-full bg-zinc-100 hover:bg-zinc-200 text-zinc-900 font-bold text-xs">
                {{ __('Gestionar Ítems') }} ({{ $product->items()->count() }})
            </a>
        </div>

        <form
            action="{{ route('products.update', $product) }}"
            method="POST"
            enctype="multipart/form-data"
            x-data="{
                selectedCategory: '{{ old('category_id', $product->category_id) }}',
                selectedSubcategory: '{{ old('subcategory_id', $product->subcategory_id) }}',
                categories: @js($categories->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'subcategories' => $c->subcategories->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values()])->values()),
                get currentSubcategories() {
                    const found = this.categories.find(c => String(c.id) === String(this.selectedCategory));
                    return found ? found.subcategories : [];
                }
            }"
            class="space-y-5"
        >
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-zinc-700 mb-1.5">{{ __('Título de la Librería') }} *</label>
                    <input type="text" name="title" value="{{ old('title', $product->title) }}" required maxlength="150" class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl px-4 py-2.5 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-[#8be836]">
                </div>

                <div>
                    <label class="block text-xs font-bold text-zinc-700 mb-1.5">{{ __('Categoría') }} *</label>
                    <select name="category_id" x-model="selectedCategory" required class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl px-4 py-2.5 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-[#8be836]">
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-zinc-700 mb-1.5">{{ __('Subcategoría') }}</label>
                    <select name="subcategory_id" x-model="selectedSubcategory" class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl px-4 py-2.5 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-[#8be836]">
                        <option value="">{{ __('Sin subcategoría') }}</option>
                        <template x-for="sub in currentSubcategories" :key="sub.id">
                            <option :value="sub.id" x-text="sub.name" :selected="String(sub.id) === String(selectedSubcategory)"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-zinc-700 mb-1.5">{{ __('Etiqueta de Tipo') }} *</label>
                    <input type="text" name="type_label" value="{{ old('type_label', $product->type_label) }}" required maxlength="50" class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl px-4 py-2.5 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-[#8be836]">
                </div>

                <div>
                    <label class="block text-xs font-bold text-zinc-700 mb-1.5">{{ __('Precio del Pack ($ USD)') }} *</label>
                    <input type="number" step="0.01" min="0" max="9999" name="price" value="{{ old('price', $product->price) }}" required class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl px-4 py-2.5 text-sm font-black focus:outline-none focus:ring-2 focus:ring-[#8be836]">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-zinc-700 mb-1.5">{{ __('Descripción') }}</label>
                    <textarea name="description" rows="4" maxlength="2000" class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl px-4 py-3 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-[#8be836]">{{ old('description', $product->description) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-zinc-700 mb-1.5">{{ __('Nueva Portada (opcional)') }}</label>
                    <div class="flex items-center gap-3 mb-2">
                        <img src="{{ $product->cover_url }}" alt="{{ $product->title }}" class="w-12 h-12 rounded-xl object-cover border border-zinc-200">
                        <span class="text-[11px] text-zinc-400">{{ __('Deja vacío para conservar la portada actual.') }}</span>
                    </div>
                    <input type="file" name="cover_image" accept="image/*" class="file-input file-input-bordered file-input-sm w-full rounded-xl text-xs bg-zinc-50">
                </div>

                <div>
                    <label class="block text-xs font-bold text-zinc-700 mb-1.5">{{ __('Nueva Vista Previa (opcional)') }}</label>
                    <p class="text-[11px] text-zinc-400 mb-2">{{ __('Audio, video o imagen de demostración.') }}</p>
                    <input type="file" name="preview_file" accept="audio/*,video/*,image/*" class="file-input file-input-bordered file-input-sm w-full rounded-xl text-xs bg-zinc-50">
                </div>
            </div>

            <div class="pt-4 border-t border-zinc-100 flex items-center justify-end gap-3">
                <a href="{{ route('creator.libraries') }}" class="px-5 py-2.5 rounded-full bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-bold text-xs">
                    {{ __('Cancelar') }}
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs cursor-pointer">
                    {{ __('Guardar Cambios') }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
