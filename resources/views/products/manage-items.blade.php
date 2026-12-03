@extends('layouts.creator')

@section('content')
<div
    x-data="{
        editModal: false,
        editUrl: '',
        editTitle: '',
        editType: '',
        editPrice: 0,
        editDescription: '',
        openEdit(url, title, type, price, description) {
            this.editUrl = url;
            this.editTitle = title;
            this.editType = type;
            this.editPrice = price;
            this.editDescription = description || '';
            this.editModal = true;
        }
    }"
    class="space-y-6"
>

    <!-- Header -->
    <div class="bg-white rounded-[32px] p-6 md:p-8 border border-zinc-200/80 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <a href="{{ route('creator.libraries') }}" class="text-xs font-bold text-zinc-500 hover:text-zinc-950 transition-colors mb-2 inline-flex items-center gap-1">
                ← Volver a Mis Librerías
            </a>
            <h1 class="text-2xl md:text-3xl font-black text-zinc-950 capitalize">{{ $product->title }}</h1>
            <p class="text-xs text-zinc-500 mt-1">
                Librería: <strong class="text-zinc-900">${{ number_format($product->price, 2) }}</strong> • Ítems: <strong class="text-zinc-900">{{ $product->items->count() }}</strong> • Suma de ítems individuales: <strong class="text-emerald-600">${{ number_format($product->items->sum('price'), 2) }}</strong>
            </p>
        </div>

        <div class="flex items-center gap-2">
            @if($product->isBlocked())
                <span class="px-3.5 py-1.5 rounded-full bg-red-100 text-red-700 text-xs font-black uppercase tracking-wider border border-red-200">
                    Bloqueado por Moderación
                </span>
            @else
                <a href="{{ route('marketplace.show', $product) }}" target="_blank" class="px-4 py-2.5 rounded-full bg-zinc-100 hover:bg-zinc-200 text-zinc-900 text-xs font-bold transition-colors inline-flex items-center gap-1">
                    <span>Ver en Marketplace</span>
                    <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                </a>
            @endif
        </div>
    </div>

    @if(session('status'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
            {{ session('status') }}
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs font-bold">
            {{ session('error') }}
        </div>
    @endif

    @if($product->isBlocked())
        <div class="p-6 rounded-[28px] bg-red-50/80 border border-red-200 text-red-900 space-y-2">
            <h3 class="font-black text-sm uppercase tracking-wider text-red-700">Esta librería ha sido bloqueada</h3>
            <p class="text-xs text-red-800">
                {{ $product->moderation_reason ?? 'Esta librería fue bloqueada por el equipo de moderación debido a un reporte o violación de las normas de la comunidad.' }}
            </p>
            <p class="text-[11px] text-red-600 font-semibold">
                Mientras esté bloqueada no puedes modificar ni vender ítems de esta librería.
            </p>
        </div>
    @else
        <!-- Formulario para agregar un nuevo ítem a la librería -->
        <div class="bg-white rounded-[32px] p-6 md:p-8 border border-zinc-200/80 space-y-4">
            <h2 class="text-base font-black text-zinc-950 flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#8be836]"></span>
                Agregar Nuevo Ítem a la Librería
            </h2>

            <form action="{{ route('products.items.store', $product) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                    <div class="sm:col-span-6">
                        <label class="block text-xs font-bold text-zinc-700 mb-1">Nombre / Título del Ítem *</label>
                        <input type="text" name="title" required placeholder="Ej. Snare Vintage Punch, Acapella Lead" class="w-full bg-zinc-50 border border-zinc-200 rounded-xl px-3 py-2 text-xs font-semibold focus:outline-none focus:ring-1 focus:ring-[#8be836]">
                    </div>

                    <div class="sm:col-span-3">
                        <label class="block text-xs font-bold text-zinc-700 mb-1">Tipo de Ítem *</label>
                        <input type="text" name="type_label" required placeholder="Audio WAV, One-Shot, Stems, Preset, ZIP..." class="w-full bg-zinc-50 border border-zinc-200 rounded-xl px-3 py-2 text-xs font-semibold focus:outline-none focus:ring-1 focus:ring-[#8be836]">
                    </div>

                    <div class="sm:col-span-3">
                        <label class="block text-xs font-bold text-zinc-800 mb-1">Precio Individual ($ USD) *</label>
                        <input type="number" step="0.01" min="0" name="price" value="5.00" required class="w-full bg-zinc-50 border border-zinc-200 rounded-xl px-3 py-2 text-xs font-black text-zinc-950 focus:outline-none focus:ring-1 focus:ring-[#8be836]">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-zinc-700 mb-1">Archivo Protegido * (ZIP, RAR, WAV, MP3, etc.)</label>
                        <input type="file" name="file" required class="file-input file-input-bordered file-input-sm w-full rounded-xl text-xs bg-zinc-50">
                    </div>

                    <div
                        x-data="{
                            previewSrc: '',
                            previewKind: '',
                            handleFile(e) {
                                if (this.previewSrc) URL.revokeObjectURL(this.previewSrc);
                                const file = e.target.files[0];
                                if (!file) { this.previewSrc = ''; this.previewKind = ''; return; }
                                this.previewSrc = URL.createObjectURL(file);
                                if (file.type.startsWith('video/')) this.previewKind = 'video';
                                else if (file.type.startsWith('image/')) this.previewKind = 'image';
                                else if (file.type.startsWith('audio/')) this.previewKind = 'audio';
                                else this.previewKind = '';
                            }
                        }"
                    >
                        <label class="block text-xs font-bold text-zinc-700 mb-1">Preview / Demo (Opcional - Audio, Video o Imagen)</label>
                        <input type="file" name="preview_file" @change="handleFile($event)" accept="audio/*,video/*,image/*" class="file-input file-input-bordered file-input-sm w-full rounded-xl text-xs bg-zinc-50">
                        <div x-show="previewSrc" x-cloak class="mt-2 p-2.5 rounded-xl bg-zinc-50 border border-zinc-200" style="display: none;">
                            <template x-if="previewKind === 'audio'">
                                <audio controls :src="previewSrc" class="w-full h-8"></audio>
                            </template>
                            <template x-if="previewKind === 'video'">
                                <video controls playsinline :src="previewSrc" class="w-full max-h-40 rounded-lg bg-black"></video>
                            </template>
                            <template x-if="previewKind === 'image'">
                                <img :src="previewSrc" alt="Vista previa" class="max-h-32 rounded-lg object-contain">
                            </template>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-zinc-700 mb-1">Descripción / Notas Opcionales</label>
                    <input type="text" name="description" placeholder="BPM, escala, formato..." class="w-full bg-zinc-50 border border-zinc-200 rounded-xl px-3 py-2 text-xs font-medium focus:outline-none">
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit" class="px-6 py-2.5 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs transition-all cursor-pointer">
                        Subir y Añadir Ítem
                    </button>
                </div>
            </form>
        </div>
    @endif

    <!-- Lista de Ítems Existentes -->
    <div class="bg-white rounded-[32px] p-6 md:p-8 border border-zinc-200/80 space-y-4">
        <h2 class="text-base font-black text-zinc-950">Ítems que componen esta Librería</h2>

        @if($items->isEmpty())
            <div class="p-8 text-center text-zinc-400 text-xs">
                No hay ítems registrados en esta librería todavía.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="table w-full text-xs">
                    <thead>
                        <tr class="text-zinc-400 border-b border-zinc-100 uppercase tracking-wider text-[10px]">
                            <th>#</th>
                            <th>Ítem</th>
                            <th>Tipo</th>
                            <th>Precio Individual</th>
                            <th>Tamaño</th>
                            <th>Estado</th>
                            <th class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @foreach($items as $index => $item)
                            <tr class="hover:bg-zinc-50/50">
                                <td class="font-bold text-zinc-400">{{ $index + 1 }}</td>
                                <td>
                                    <div class="font-extrabold text-zinc-900 mb-1.5">{{ $item->title }}</div>
                                    @if($item->preview_file_path && $item->preview_url)
                                        <x-media-preview
                                            variant="compact"
                                            :src="$item->preview_url"
                                            :type="$item->preview_type"
                                            :title="$item->title"
                                            :subtitle="$product->title"
                                            :poster="$product->cover_url"
                                        />
                                    @endif
                                </td>
                                <td>
                                    <span class="px-2 py-0.5 rounded-full bg-zinc-100 font-bold text-zinc-700 text-[10px]">
                                        {{ $item->type_label }}
                                    </span>
                                </td>
                                <td>
                                    <span class="font-extrabold text-xs text-zinc-950">${{ number_format($item->price, 2) }}</span>
                                </td>
                                <td class="font-mono text-zinc-500">{{ $item->formatted_size }}</td>
                                <td>
                                    @if($item->isBlocked())
                                        <span class="badge badge-error badge-sm text-[10px] font-bold">Bloqueado</span>
                                    @elseif($item->isHidden())
                                        <span class="badge badge-warning badge-sm text-[10px] font-bold">Oculto</span>
                                    @else
                                        <span class="badge badge-success badge-sm text-[10px] font-bold text-white">Activo</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    @if(!$product->isBlocked())
                                        <button
                                            type="button"
                                            @click="openEdit('{{ route('products.items.update', $item) }}', {{ Js::from($item->title) }}, {{ Js::from($item->type_label) }}, {{ (float) $item->price }}, {{ Js::from($item->description ?? '') }})"
                                            class="px-2.5 py-1 text-zinc-700 hover:text-zinc-950 font-bold text-xs hover:underline cursor-pointer mr-1"
                                        >
                                            {{ __('Editar') }}
                                        </button>
                                        <form action="{{ route('products.items.destroy', $item) }}" method="POST" onsubmit="return confirm('¿Seguro que deseas eliminar este ítem?');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 text-red-500 hover:text-red-700 font-bold text-xs hover:underline cursor-pointer">
                                                {{ __('Eliminar') }}
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-zinc-400 italic text-[11px]">Bloqueado</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Modal Editar Ítem -->
    <div x-show="editModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" style="display: none;">
        <div @click.away="editModal = false" class="bg-white rounded-[28px] p-6 md:p-8 max-w-lg w-full border border-zinc-200 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-black text-zinc-950">{{ __('Editar Ítem') }}</h3>
                <button type="button" @click="editModal = false" class="text-zinc-400 hover:text-zinc-900 cursor-pointer"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <form :action="editUrl" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-bold text-zinc-700 mb-1">{{ __('Título del Ítem') }} *</label>
                    <input type="text" name="title" x-model="editTitle" required class="w-full bg-zinc-50 border border-zinc-200 rounded-xl px-3 py-2 text-xs font-semibold">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-zinc-700 mb-1">{{ __('Tipo') }} *</label>
                        <input type="text" name="type_label" x-model="editType" required class="w-full bg-zinc-50 border border-zinc-200 rounded-xl px-3 py-2 text-xs font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-zinc-700 mb-1">{{ __('Precio ($ USD)') }}</label>
                        <input type="number" step="0.01" min="0" name="price" x-model="editPrice" class="w-full bg-zinc-50 border border-zinc-200 rounded-xl px-3 py-2 text-xs font-black">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-zinc-700 mb-1">{{ __('Descripción') }}</label>
                    <input type="text" name="description" x-model="editDescription" class="w-full bg-zinc-50 border border-zinc-200 rounded-xl px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold text-zinc-700 mb-1">{{ __('Nuevo Preview (opcional)') }}</label>
                    <input type="file" name="preview_file" accept="audio/*,video/*,image/*" class="file-input file-input-bordered file-input-sm w-full rounded-xl text-xs bg-zinc-50">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editModal = false" class="px-4 py-2 rounded-full bg-zinc-100 text-zinc-700 text-xs font-bold cursor-pointer">{{ __('Cancelar') }}</button>
                    <button type="submit" class="px-5 py-2 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 text-xs font-black cursor-pointer">{{ __('Guardar Cambios') }}</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
