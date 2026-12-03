@extends('layouts.admin')

@section('content')
<div class="bg-white rounded-3xl p-6 md:p-10 border border-zinc-200/80 space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-black text-zinc-950 tracking-tight">Moderación de Recursos</h1>
            <p class="text-xs text-zinc-500 mt-1">Supervisa y publica o archiva recursos de la comunidad.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.categories') }}" class="px-4 py-2 rounded-full bg-[#8be836] text-zinc-950 font-bold text-xs hover:bg-[#7bd12e]">
                Categorías & Subcategorías
            </a>
            <a href="{{ route('admin.index') }}" class="text-xs font-bold text-zinc-600 hover:text-black">
                ← Volver a Métricas
            </a>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="table w-full text-sm">
            <thead>
                <tr class="border-b border-zinc-200 text-zinc-400 text-xs">
                    <th>Recurso</th>
                    <th>Vendedor</th>
                    <th>Categoría</th>
                    <th>Precio</th>
                    <th>Ventas</th>
                    <th>Estado</th>
                    <th class="text-right">Moderación</th>
                </tr>
            </thead>
            <tbody>
                @foreach($products as $product)
                    <tr class="border-b border-zinc-100 hover:bg-zinc-50">
                        <td class="font-bold text-zinc-900 flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl overflow-hidden bg-black flex-shrink-0">
                                <img src="{{ $product->cover_url }}" alt="{{ $product->title }}" class="w-full h-full object-cover">
                            </div>
                            <span class="truncate max-w-xs">{{ $product->title }}</span>
                        </td>
                        <td class="text-xs text-zinc-600">{{ $product->user->name }}</td>
                        <td class="text-xs font-semibold text-zinc-500">
                            <span class="block text-zinc-900 font-bold">{{ $product->category->name }}</span>
                            @if($product->subcategory)
                                <span class="text-[10px] text-zinc-400 block">{{ $product->subcategory->name }}</span>
                            @endif
                        </td>
                        <td class="font-extrabold text-zinc-900">${{ number_format($product->price, 2) }}</td>
                        <td class="text-xs text-zinc-600">{{ $product->sales_count }}</td>
                        <td>
                            @if($product->status === 'published')
                                <span class="badge badge-success badge-sm text-[10px] font-bold">PUBLICADO</span>
                            @else
                                <span class="badge badge-neutral badge-sm text-[10px]">ARCHIVADO</span>
                            @endif
                        </td>
                        <td class="text-right">
                            <form action="{{ route('admin.products.toggle', $product) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="px-3 py-1 rounded-full text-xs font-bold {{ $product->status === 'published' ? 'bg-red-50 text-red-700 hover:bg-red-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                    {{ $product->status === 'published' ? 'Archivar' : 'Publicar' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $products->links() }}
    </div>
</div>
@endsection
