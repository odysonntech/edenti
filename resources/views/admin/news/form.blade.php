@extends('layouts.admin')

@section('content')
<div class="space-y-6">

    <div>
        <a href="{{ route('admin.news.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-zinc-500 hover:text-zinc-950 transition-colors">
            ← Volver al Gestor de Noticias
        </a>
    </div>

    <div class="bg-white rounded-[32px] p-6 md:p-10 border border-zinc-200/80 space-y-6">
        
        <div class="border-b border-zinc-100 pb-4">
            <h1 class="text-2xl font-black text-zinc-950">
                {{ $news->exists ? 'Editar Noticia: ' . $news->title : 'Redactar Nueva Noticia o Comunicado' }}
            </h1>
            <p class="text-xs text-zinc-500 mt-1">
                Publica anuncios oficiales para la comunidad de creativos de edenti.
            </p>
        </div>

        <form 
            action="{{ $news->exists ? route('admin.news.update', $news) : route('admin.news.store') }}" 
            method="POST" 
            enctype="multipart/form-data" 
            class="space-y-6"
        >
            @csrf
            @if($news->exists)
                @method('PUT')
            @endif

            <!-- Título -->
            <div>
                <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">
                    Título de la Noticia *
                </label>
                <input 
                    type="text" 
                    name="title" 
                    value="{{ old('title', $news->title) }}" 
                    required 
                    placeholder="Ej. Nuevo sistema de descuentos y compras por ítem disponible" 
                    class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-3 px-4 text-sm font-bold text-zinc-900 focus:outline-none focus:ring-2 focus:ring-[#8be836]"
                >
            </div>

            <!-- Categoría -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">
                        Categoría *
                    </label>
                    <input 
                        type="text" 
                        name="category" 
                        value="{{ old('category', $news->category ?? 'Actualización') }}" 
                        required 
                        list="categories_list"
                        placeholder="Ej. Actualización, Comunidad, Lanzamiento" 
                        class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl py-3 px-4 text-xs font-bold text-zinc-900 focus:outline-none focus:ring-2 focus:ring-[#8be836]"
                    >
                    <datalist id="categories_list">
                        <option value="Actualización">
                        <option value="Lanzamiento">
                        <option value="Comunidad">
                        <option value="Tutorial">
                        <option value="Promoción">
                    </datalist>
                </div>

                <div>
                    <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">
                        Imagen de Portada (Opcional)
                    </label>
                    <input 
                        type="file" 
                        name="cover_image" 
                        accept="image/*"
                        class="file-input file-input-bordered file-input-sm w-full rounded-2xl bg-zinc-50 border-zinc-200 text-xs"
                    >
                </div>
            </div>

            <!-- Extracto -->
            <div>
                <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">
                    Extracto Breve (Resumen para la tarjeta)
                </label>
                <textarea 
                    name="excerpt" 
                    rows="2" 
                    placeholder="Breve resumen de 1 a 2 líneas que aparecerá en el listado..."
                    class="w-full bg-zinc-50 border border-zinc-200 rounded-2xl p-3 text-xs text-zinc-900 focus:outline-none focus:ring-2 focus:ring-[#8be836]"
                >{{ old('excerpt', $news->excerpt) }}</textarea>
            </div>

            <!-- Contenido con Editor Enriquecido Quill -->
            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">
                    Cuerpo del Artículo / Contenido *
                </label>

                <!-- Input oculto para enviar el HTML al backend -->
                <input type="hidden" name="content" id="news-content-input" value="{{ old('content', $news->content) }}">

                <!-- Contenedor del Editor Quill con estilo limpio Edenti (Sin sombras) -->
                <div class="border border-zinc-200 rounded-2xl overflow-hidden bg-white focus-within:ring-2 focus-within:ring-[#8be836] focus-within:border-transparent transition-all">
                    <!-- Barra de Herramientas Personalizada de Quill -->
                    <div id="quill-toolbar" class="bg-zinc-50 border-b border-zinc-200 p-2 flex flex-wrap gap-1 text-xs">
                        <span class="ql-formats">
                            <select class="ql-header text-xs">
                                <option value="1">Título 1 (H1)</option>
                                <option value="2">Título 2 (H2)</option>
                                <option value="3">Título 3 (H3)</option>
                                <option selected>Párrafo Normal</option>
                            </select>
                        </span>
                        <span class="ql-formats">
                            <button class="ql-bold" title="Negrita"></button>
                            <button class="ql-italic" title="Cursiva"></button>
                            <button class="ql-underline" title="Subrayado"></button>
                            <button class="ql-strike" title="Tachado"></button>
                        </span>
                        <span class="ql-formats">
                            <button class="ql-list" value="ordered" title="Lista numerada"></button>
                            <button class="ql-list" value="bullet" title="Lista con viñetas"></button>
                        </span>
                        <span class="ql-formats">
                            <button class="ql-blockquote" title="Cita"></button>
                            <button class="ql-code-block" title="Bloque de código"></button>
                        </span>
                        <span class="ql-formats">
                            <button class="ql-link" title="Insertar enlace"></button>
                            <button class="ql-image" title="Insertar imagen"></button>
                        </span>
                        <span class="ql-formats">
                            <button class="ql-clean" title="Limpiar formato"></button>
                        </span>
                    </div>

                    <!-- Área Editable Quill -->
                    <div id="quill-editor" class="min-h-[300px] p-5 text-sm md:text-base text-zinc-900 leading-relaxed">
                        {!! old('content', $news->content) !!}
                    </div>
                </div>

                <div class="flex items-center justify-between text-[11px] text-zinc-400 mt-1 px-1">
                    <span>Editor enriquecido Quill activado. Puedes dar formato, insertar títulos, enlaces e imágenes.</span>
                    <span id="char-counter" class="font-mono text-zinc-400"></span>
                </div>
            </div>

            <!-- Opciones de Publicación & Notificación -->
            <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200/80 space-y-3">
                <label class="flex items-center gap-3 cursor-pointer">
                    <input 
                        type="checkbox" 
                        name="is_published" 
                        value="1" 
                        {{ old('is_published', $news->exists ? $news->is_published : true) ? 'checked' : '' }}
                        class="checkbox checkbox-sm checkbox-success rounded"
                    >
                    <span class="text-xs font-bold text-zinc-800">Publicar inmediatamente (visible para todos los usuarios)</span>
                </label>

                @if(!$news->exists)
                    <label class="flex items-center gap-3 cursor-pointer border-t border-zinc-200 pt-3">
                        <input 
                            type="checkbox" 
                            name="notify_users" 
                            value="1" 
                            class="checkbox checkbox-sm checkbox-success rounded"
                        >
                        <span class="text-xs font-bold text-zinc-800 inline-flex items-center gap-1.5">
                            <i data-lucide="bell" class="w-3.5 h-3.5 text-zinc-600"></i>
                            <span>Enviar notificación instantánea a todos los usuarios de edenti</span>
                        </span>
                    </label>
                @endif
            </div>

            <!-- Botones -->
            <div class="flex items-center justify-end gap-3 pt-4">
                <a href="{{ route('admin.news.index') }}" class="px-5 py-2.5 rounded-full text-xs font-bold text-zinc-600 hover:text-zinc-950">
                    Cancelar
                </a>
                <button type="submit" class="px-8 py-3 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs transition-all cursor-pointer">
                    {{ $news->exists ? 'Guardar Cambios' : 'Publicar Noticia' }}
                </button>
            </div>

        </form>

    </div>

</div>

<!-- Quill Rich Text Editor Assets & Inicialización -->
<link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">
<style>
    .ql-toolbar.ql-snow {
        border: none !important;
        font-family: inherit !important;
        padding: 10px 14px !important;
    }
    .ql-container.ql-snow {
        border: none !important;
        font-family: 'Plus Jakarta Sans', sans-serif !important;
        font-size: 0.925rem !important;
    }
    .ql-editor {
        min-height: 280px !important;
        line-height: 1.7 !important;
        color: #18181b !important;
        padding: 16px !important;
    }
    .ql-editor.ql-blank::before {
        color: #a1a1aa !important;
        font-style: normal !important;
        left: 16px !important;
    }
    .ql-snow .ql-picker-label {
        color: #3f3f46 !important;
        font-weight: 700 !important;
    }
    .ql-snow .ql-stroke {
        stroke: #52525b !important;
    }
    .ql-snow .ql-fill {
        fill: #52525b !important;
    }
    .ql-snow .ql-active .ql-stroke,
    .ql-snow .ql-picker-label.ql-active .ql-stroke,
    .ql-snow button:hover .ql-stroke {
        stroke: #18181b !important;
    }
    .ql-snow .ql-active .ql-fill,
    .ql-snow button:hover .ql-fill {
        fill: #18181b !important;
    }
    .ql-snow .ql-picker-options {
        background-color: #ffffff !important;
        border: 1px solid #e4e4e7 !important;
        border-radius: 12px !important;
        padding: 6px !important;
    }
    .ql-snow .ql-picker-item:hover {
        background-color: #f4f4f5 !important;
        border-radius: 6px !important;
        color: #18181b !important;
    }
</style>
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const toolbarOptions = [
            [{ 'header': [1, 2, 3, false] }],
            ['bold', 'italic', 'underline', 'strike'],
            [{ 'list': 'ordered'}, { 'list': 'bullet' }],
            ['blockquote', 'code-block'],
            ['link', 'image'],
            ['clean']
        ];

        const quill = new Quill('#quill-editor', {
            modules: {
                toolbar: '#quill-toolbar'
            },
            theme: 'snow',
            placeholder: 'Escribe el contenido completo del artículo o comunicado oficial...'
        });

        const form = document.querySelector('form');
        const hiddenInput = document.getElementById('news-content-input');
        const counter = document.getElementById('char-counter');

        function updateCounter() {
            const length = quill.getText().trim().length;
            if (counter) {
                counter.textContent = length + ' caracteres';
            }
        }

        quill.on('text-change', function() {
            hiddenInput.value = quill.root.innerHTML;
            updateCounter();
        });

        updateCounter();

        form.addEventListener('submit', function(e) {
            const html = quill.root.innerHTML;
            // Si el editor solo contiene párrafos vacíos o espacios, vaciar el campo
            if (quill.getText().trim().length === 0 && !html.includes('<img')) {
                hiddenInput.value = '';
                alert('El cuerpo del artículo no puede estar vacío.');
                e.preventDefault();
                return false;
            }
            hiddenInput.value = html;
        });
    });
</script>
@endsection
