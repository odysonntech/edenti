@extends('layouts.edenti')

@section('content')
@php
    $licenseCode = 'EDENTI-LIC-'.str_pad((string) $purchase->id, 6, '0', STR_PAD_LEFT).'-'.strtoupper(substr(md5($purchase->id.'|'.$purchase->created_at), 0, 6));
@endphp
<div class="max-w-3xl mx-auto space-y-5">
    <div class="flex items-center justify-between gap-3 print:hidden">
        <a href="{{ route('library.index') }}" class="text-xs font-bold text-zinc-600 hover:text-zinc-950">
            ← {{ __('Volver a Mi Librería') }}
        </a>
        <button type="button" onclick="window.print()" class="px-5 py-2.5 rounded-full bg-[#8be836] hover:bg-[#7bd12e] text-zinc-950 font-black text-xs inline-flex items-center gap-2 cursor-pointer">
            <i data-lucide="printer" class="w-4 h-4"></i>
            <span>{{ __('Imprimir / Guardar PDF') }}</span>
        </button>
    </div>

    <div class="bg-white rounded-[32px] p-8 md:p-10 border border-zinc-200/90 space-y-8">
        <div class="flex items-start justify-between gap-4 border-b border-zinc-100 pb-6 flex-wrap">
            <div>
                <span class="text-3xl font-black tracking-tight text-zinc-950">edenti<span class="text-[#6fae2b]">.</span></span>
                <p class="text-xs font-bold text-zinc-400 uppercase tracking-wider mt-1">{{ __('Certificado de Licencia Comercial & Comprobante') }}</p>
            </div>
            <div class="text-right">
                <span class="inline-block px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-black uppercase">
                    {{ __('Licencia Activa') }}
                </span>
                <p class="text-xs font-mono text-zinc-500 mt-2">{{ $licenseCode }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-xs">
            <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-100 space-y-1">
                <span class="text-[10px] font-black uppercase tracking-wider text-zinc-400 block">{{ __('Titular de la Licencia (Comprador)') }}</span>
                <p class="text-sm font-black text-zinc-950">{{ $purchase->buyer?->name ?? 'Usuario' }}</p>
                <p class="text-zinc-500">{{ $purchase->buyer?->email }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-100 space-y-1">
                <span class="text-[10px] font-black uppercase tracking-wider text-zinc-400 block">{{ __('Autor / Creador Original') }}</span>
                <p class="text-sm font-black text-zinc-950">{{ $purchase->seller?->name ?? 'Creador edenti' }}</p>
                <p class="text-zinc-500">{{ $purchase->created_at?->format('d/m/Y H:i') }} UTC</p>
            </div>
        </div>

        <div class="border border-zinc-200/80 rounded-2xl overflow-hidden">
            <table class="w-full text-xs">
                <thead class="bg-zinc-50 border-b border-zinc-200/80 text-[10px] uppercase text-zinc-400">
                    <tr>
                        <th class="text-left p-4">{{ __('Recurso Adquirido') }}</th>
                        <th class="text-left p-4">{{ __('Tipo') }}</th>
                        <th class="text-right p-4">{{ __('Descuento') }}</th>
                        <th class="text-right p-4">{{ __('Total Pagado') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="p-4 font-black text-zinc-950">
                            @if($purchase->productItem)
                                {{ $purchase->productItem->title }}
                                <span class="block text-[11px] font-normal text-zinc-500">{{ $purchase->product?->title }}</span>
                            @else
                                {{ $purchase->product?->title ?? 'Librería digital' }}
                            @endif
                        </td>
                        <td class="p-4 text-zinc-600 font-semibold">
                            {{ $purchase->productItem ? __('Ítem Individual') : __('Librería Completa') }}
                        </td>
                        <td class="p-4 text-right text-emerald-600 font-bold">
                            -${{ number_format((float) $purchase->discount_amount, 2) }}
                        </td>
                        <td class="p-4 text-right font-black text-zinc-950 text-sm">
                            ${{ number_format((float) $purchase->price_paid, 2) }} USD
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="p-5 rounded-2xl bg-zinc-950 text-zinc-300 text-xs space-y-2 leading-relaxed">
            <h3 class="text-white font-black uppercase tracking-wider text-[11px]">{{ __('Derechos Otorgados (Licencia Royalty-Free)') }}</h3>
            <p>
                {{ __('Este certificado acredita el derecho mundial, perpetuo y no exclusivo de usar el recurso digital indicado en proyectos personales y comerciales (música, video, diseño, contenido audiovisual y medios digitales), sin necesidad de pagos adicionales de regalías.') }}
            </p>
            <p class="text-zinc-400">
                {{ __('No está permitida la reventa, redistribución ni publicación de los archivos originales sin modificar como pack o recurso independiente.') }}
            </p>
        </div>
    </div>
</div>
@endsection
