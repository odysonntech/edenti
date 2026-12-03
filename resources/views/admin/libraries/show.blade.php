@extends('layouts.admin')

@section('content')
<div class="space-y-6">

    <!-- Top Navigation & Title -->
    <div class="bg-white rounded-[32px] p-6 md:p-8 border border-zinc-200/80 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <a href="{{ route('admin.libraries.index') }}" class="text-xs font-bold text-zinc-500 hover:text-zinc-950 inline-flex items-center gap-1 mb-2">
                ← Volver a Lista de Librerías
            </a>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl md:text-3xl font-black text-zinc-950 capitalize">{{ $product->title }}</h1>
                @if($product->isBlocked())
                    <span class="badge badge-error text-white font-black text-xs uppercase">Bloqueada</span>
                @elseif($product->isHidden())
                    <span class="badge badge-warning font-bold text-xs">Oculta</span>
                @else
                    <span class="badge badge-success text-white font-bold text-xs">Publicada</span>
                @endif
            </div>
            <p class="text-xs text-zinc-500 mt-1">
                Creador: <strong class="text-zinc-800">{{ $product->user->name }}</strong> ({{ $product->user->email }}) • Categoría: <strong>{{ $product->category->name }}</strong>
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('marketplace.show', $product) }}" target="_blank" class="px-4 py-2 rounded-full bg-zinc-100 hover:bg-zinc-200 text-zinc-800 text-xs font-bold inline-flex items-center gap-1">
                <span>Ver en Tienda</span>
                <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
            </a>
        </div>
    </div>

    @if(session('status'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
            {{ session('status') }}
        </div>
    @endif

    <!-- Vista Previa Multimedia de la Librería (Portada + Preview Principal) -->
    <div class="bg-white rounded-[32px] p-6 border border-zinc-200/80">
        <h2 class="text-sm font-black uppercase tracking-wider text-zinc-900 flex items-center gap-2 mb-4">
            <i data-lucide="play-circle" class="w-4 h-4 text-zinc-700"></i> Vista Previa Multimedia
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-12 gap-5 items-start">
            <div class="md:col-span-4">
                <div class="aspect-video md:aspect-square rounded-2xl overflow-hidden bg-black border border-zinc-200 relative group">
                    <img src="{{ $product->cover_url }}" alt="{{ $product->title }}" class="w-full h-full object-cover">
                    <button
                        type="button"
                        onclick='window.openMediaPreview({!! \App\Support\MediaPreview::jsonPayload($product->cover_url, "image", $product->title, "Portada de librería") !!})'
                        class="absolute bottom-2.5 right-2.5 px-3 py-1 rounded-full bg-black/80 hover:bg-black text-white text-[10px] font-black inline-flex items-center gap-1 cursor-pointer border border-white/15"
                    >
                        <i data-lucide="maximize-2" class="w-3 h-3 text-[#8be836]"></i>
                        <span>Ampliar Portada</span>
                    </button>
                </div>
            </div>
            <div class="md:col-span-8">
                @if($product->preview_file_path && $product->preview_url)
                    <x-media-preview
                        variant="full"
                        :src="$product->preview_url"
                        :type="$product->preview_type"
                        :title="$product->title"
                        :subtitle="$product->user->name ?? 'Creador'"
                        :poster="$product->cover_url"
                    />
                @else
                    <div class="p-6 rounded-2xl bg-zinc-50 border border-dashed border-zinc-200 text-center text-xs text-zinc-500">
                        Esta librería no tiene un archivo de preview principal cargado (solo portada).
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Control de Moderación de la Librería -->
    <div class="bg-white rounded-[32px] p-6 border border-zinc-200/80 space-y-4">
        <h2 class="text-sm font-black uppercase tracking-wider text-zinc-900 flex items-center gap-2">
            <i data-lucide="shield" class="w-4 h-4 text-zinc-700"></i> Moderación de la Librería
        </h2>

        <form action="{{ route('admin.libraries.status', $product) }}" method="POST" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            @csrf
            <div class="md:col-span-3">
                <label class="block text-xs font-bold text-zinc-700 mb-1">Estado de la Librería</label>
                <select name="status" class="w-full bg-zinc-50 border border-zinc-200 rounded-xl px-3 py-2 text-xs font-bold focus:outline-none">
                    <option value="published" {{ $product->status === 'published' ? 'selected' : '' }}>Publicada (Visible)</option>
                    <option value="hidden" {{ $product->status === 'hidden' ? 'selected' : '' }}>Oculta (Catálogo privado)</option>
                    <option value="blocked" {{ $product->status === 'blocked' ? 'selected' : '' }}>Bloqueada (Inhabilitada por moderación)</option>
                </select>
            </div>

            <div class="md:col-span-7">
                <label class="block text-xs font-bold text-zinc-700 mb-1">Motivo de Moderación / Bloqueo (Visible para el usuario si es bloqueada)</label>
                <input type="text" name="moderation_reason" value="{{ $product->moderation_reason }}" placeholder="Ej. Infracción de derechos DMCA, reclamo de titularidad, contenido inapropiado..." class="w-full bg-zinc-50 border border-zinc-200 rounded-xl px-3 py-2 text-xs focus:outline-none">
            </div>

            <div class="md:col-span-2">
                <button type="submit" class="w-full py-2.5 rounded-full bg-zinc-950 hover:bg-black text-white font-bold text-xs cursor-pointer">
                    Actualizar Estado
                </button>
            </div>
        </form>

        @if($product->moderated_by)
            <div class="text-[11px] text-zinc-400">
                Última moderación por: <strong class="text-zinc-600">{{ $product->moderator?->name ?? 'Admin' }}</strong>
            </div>
        @endif
    </div>

    {{-- Reclamaciones de Derechos Asociadas (Deshabilitado temporalmente)
    @if($product->copyrightClaims->isNotEmpty())
        <div class="bg-red-50/60 rounded-[32px] p-6 border border-red-200 space-y-3">
            <h2 class="text-sm font-black uppercase tracking-wider text-red-900 flex items-center gap-2">
                <i data-lucide="scale" class="w-4 h-4 text-red-700"></i> Reclamaciones de Derechos Asociadas ({{ $product->copyrightClaims->count() }})
            </h2>

            <div class="space-y-2">
                @foreach($product->copyrightClaims as $claim)
                    <div class="p-3 bg-white rounded-2xl border border-red-200 flex items-center justify-between text-xs">
                        <div>
                            <span class="font-extrabold text-zinc-900">Reclamación #{{ $claim->id }}</span> por <strong>{{ $claim->claimant_name }}</strong>
                            <span class="text-zinc-500">({{ $claim->claimant_email }})</span>
                            <span class="block text-[11px] text-zinc-500">
                                Obra Original: <a href="{{ $claim->original_work_url }}" target="_blank" class="text-blue-600 underline font-semibold">{{ $claim->original_work_title }}</a>
                                @if($claim->product_item_id)
                                    • Ítem: <strong>{{ $claim->productItem?->title ?? 'Ítem' }}</strong>
                                @endif
                            </span>
                        </div>

                        <div class="flex items-center gap-3">
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase border {{ $claim->status_badge['bg'] }}">
                                {{ $claim->status_badge['label'] }}
                            </span>
                            <a href="{{ route('admin.copyright.show', $claim) }}" class="px-3 py-1 rounded-full bg-zinc-900 hover:bg-black text-white text-[11px] font-bold">
                                Revisar Caso →
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
    --}}

    <!-- Formulario para que el Admin Agregue Ítems a la Librería -->
    <div class="bg-white rounded-[32px] p-6 border border-zinc-200/80 space-y-4">
        <h2 class="text-base font-black text-zinc-950 flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-[#8be836]"></span>
            Agregar Nuevo Ítem a esta Librería (Admin)
        </h2>

        <form action="{{ route('admin.libraries.items.store', $product) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                <div class="sm:col-span-5">
                    <label class="block text-xs font-bold text-zinc-700 mb-1">Título del Ítem *</label>
                    <input type="text" name="title" required placeholder="Ej. Hi-Hat Closed 808" class="w-full bg-zinc-50 border border-zinc-200 rounded-xl px-3 py-2 text-xs font-semibold focus:outline-none">
                </div>

                <div class="sm:col-span-4">
                    <label class="block text-xs font-bold text-zinc-700 mb-1">Tipo de Ítem *</label>
                    <input type="text" name="type_label" required placeholder="Audio WAV, Loop, One-Shot, Plantilla, Preset, ZIP..." class="w-full bg-zinc-50 border border-zinc-200 rounded-xl px-3 py-2 text-xs font-semibold focus:outline-none">
                </div>

                <div class="sm:col-span-3">
                    <label class="block text-xs font-bold text-zinc-800 mb-1">Precio ($ USD) *</label>
                    <input type="number" step="0.01" min="0" name="price" value="5.00" required class="w-full bg-zinc-50 border border-zinc-200 rounded-xl px-3 py-2 text-xs font-black text-zinc-950 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-zinc-700 mb-1">Archivo Protegido * (ZIP, RAR, WAV, MP3, etc.)</label>
                    <input type="file" name="file" required class="file-input file-input-bordered file-input-sm w-full rounded-xl text-xs bg-zinc-50">
                </div>

                <div>
                    <label class="block text-xs font-bold text-zinc-700 mb-1">Preview Demo (Opcional - Audio, Video o Imagen)</label>
                    <input type="file" name="preview_file" accept="audio/*,video/*,image/*" class="file-input file-input-bordered file-input-sm w-full rounded-xl text-xs bg-zinc-50">
                </div>
            </div>

            <div class="flex justify-end pt-1">
                <button type="submit" class="px-5 py-2 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs transition-all cursor-pointer">
                    + Cargar y Añadir Ítem
                </button>
            </div>
        </form>
    </div>

    <!-- Lista y Moderación de Ítems Individuales -->
    <div class="bg-white rounded-[32px] p-6 border border-zinc-200/80 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-black text-zinc-950">Ítems de la Librería ({{ $product->items->count() }})</h2>
            <span class="text-xs text-zinc-400">Total almacenamiento: <strong>{{ number_format($product->file_size_bytes / 1048576, 2) }} MB</strong></span>
        </div>

        @if($product->items->isEmpty())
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
                            <th>Descargas</th>
                            <th>Estado</th>
                            <th class="text-right">Moderación de Ítem</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @foreach($product->items as $index => $item)
                            <tr class="hover:bg-zinc-50/60 {{ $item->isBlocked() ? 'bg-red-50/20' : '' }}">
                                <td class="font-bold text-zinc-400">{{ $index + 1 }}</td>
                                <td>
                                    <div class="font-extrabold text-zinc-900">{{ $item->title }}</div>
                                    <span class="text-[10px] text-zinc-400 block mb-1.5">{{ $item->file_name }}</span>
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
                                    <span class="font-black text-zinc-950 text-xs">${{ number_format($item->price, 2) }}</span>
                                </td>
                                <td class="font-mono text-zinc-600">{{ $item->formatted_size }}</td>
                                <td class="font-bold text-zinc-700">{{ $item->downloads_count }}</td>
                                <td>
                                    @if($item->isBlocked())
                                        <span class="badge badge-error text-white font-black text-[10px] uppercase">Bloqueado</span>
                                    @elseif($item->isHidden())
                                        <span class="badge badge-warning font-bold text-[10px]">Oculto</span>
                                    @else
                                        <span class="badge badge-success text-white font-bold text-[10px]">Activo</span>
                                    @endif
                                </td>
                                <td class="text-right space-x-1">
                                    <!-- Descarga directa por Admin -->
                                    <a href="{{ route('purchase.download-item', $item) }}" class="px-2 py-1 rounded bg-zinc-100 hover:bg-zinc-200 text-zinc-700 text-[10px] font-bold inline-flex items-center gap-1" title="Descargar archivo">
                                        <span>Descargar</span>
                                        <i data-lucide="download" class="w-3 h-3"></i>
                                    </a>

                                    <!-- Modal Moderación de Ítem -->
                                    <div class="inline-block" x-data="{ openItemModal: false, itemStatus: '{{ $item->status }}', reason: '{{ addslashes($item->moderation_reason ?? '') }}' }">
                                        <button @click="openItemModal = true" class="px-2 py-1 rounded {{ $item->isBlocked() ? 'bg-red-100 text-red-700' : 'bg-zinc-100 text-zinc-700' }} hover:bg-zinc-200 text-[10px] font-bold cursor-pointer inline-flex items-center gap-1">
                                            <span>Moderar</span>
                                            <i data-lucide="settings" class="w-3 h-3"></i>
                                        </button>

                                        <div x-show="openItemModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 text-left" style="display: none;">
                                            <div @click.away="openItemModal = false" class="bg-white rounded-3xl p-6 max-w-sm w-full space-y-4 border border-zinc-200">
                                                <h3 class="font-black text-sm text-zinc-950">Moderar Ítem: {{ $item->title }}</h3>

                                                <form action="{{ route('admin.libraries.items.status', $item) }}" method="POST" class="space-y-3">
                                                    @csrf
                                                    <div>
                                                        <label class="block text-[11px] font-bold text-zinc-700 mb-1">Estado del Ítem:</label>
                                                        <select name="status" x-model="itemStatus" class="w-full bg-zinc-50 border border-zinc-200 rounded-xl p-2 text-xs font-semibold">
                                                            <option value="published">Publicado (Activo)</option>
                                                            <option value="hidden">Oculto</option>
                                                            <option value="blocked">Bloqueado (No descargable ni visible)</option>
                                                        </select>
                                                    </div>

                                                    <div x-show="itemStatus === 'blocked'">
                                                        <label class="block text-[11px] font-bold text-red-700 mb-1">Motivo de Bloqueo del Ítem</label>
                                                        <textarea name="moderation_reason" x-model="reason" rows="2" placeholder="Reclamación de sample, audio robado, etc." class="w-full bg-zinc-50 border border-red-200 rounded-xl p-2 text-xs"></textarea>
                                                    </div>

                                                    <div class="flex justify-end gap-2 pt-2">
                                                        <button type="button" @click="openItemModal = false" class="px-3 py-1 text-xs font-bold text-zinc-500">Cancelar</button>
                                                        <button type="submit" class="px-4 py-1.5 rounded-full bg-zinc-950 text-white font-bold text-xs">Guardar</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Eliminar Ítem -->
                                    <form action="{{ route('admin.libraries.items.destroy', $item) }}" method="POST" onsubmit="return confirm('¿Seguro que deseas eliminar este ítem?');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-500 hover:text-red-700 font-bold p-1 cursor-pointer inline-flex items-center justify-center align-middle" title="Eliminar ítem">
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

</div>
@endsection
