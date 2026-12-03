@extends('layouts.edenti')

@section('content')
<div class="max-w-4xl mx-auto bg-white rounded-[32px] p-6 md:p-10 border border-zinc-200/80 space-y-8">
    <div class="flex items-center justify-between flex-wrap gap-3 border-b border-zinc-100 pb-6">
        <div>
            <span class="inline-block px-3 py-1 rounded-full bg-[#8be836]/20 text-zinc-900 text-[11px] font-black uppercase tracking-wider mb-2">
                edenti
            </span>
            <h1 class="text-3xl font-black text-zinc-950 tracking-tight">{{ $title }}</h1>
            <p class="text-xs text-zinc-500 mt-1">{{ $subtitle }}</p>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('legal.terms') }}" class="px-3.5 py-1.5 rounded-full text-xs font-bold {{ $pageKey === 'terms' ? 'bg-zinc-950 text-white' : 'bg-zinc-100 text-zinc-700 hover:bg-zinc-200' }}">{{ __('Términos') }}</a>
            <a href="{{ route('legal.privacy') }}" class="px-3.5 py-1.5 rounded-full text-xs font-bold {{ $pageKey === 'privacy' ? 'bg-zinc-950 text-white' : 'bg-zinc-100 text-zinc-700 hover:bg-zinc-200' }}">{{ __('Privacidad') }}</a>
            <a href="{{ route('legal.license') }}" class="px-3.5 py-1.5 rounded-full text-xs font-bold {{ $pageKey === 'license' ? 'bg-zinc-950 text-white' : 'bg-zinc-100 text-zinc-700 hover:bg-zinc-200' }}">{{ __('Licencias') }}</a>
            <a href="{{ route('legal.help') }}" class="px-3.5 py-1.5 rounded-full text-xs font-bold {{ $pageKey === 'help' ? 'bg-zinc-950 text-white' : 'bg-zinc-100 text-zinc-700 hover:bg-zinc-200' }}">{{ __('Ayuda') }}</a>
        </div>
    </div>

    <div class="space-y-6 text-sm text-zinc-700 leading-relaxed">
        @if($pageKey === 'terms')
            <section class="space-y-2">
                <h2 class="text-base font-black text-zinc-950">1. {{ __('Uso de la plataforma') }}</h2>
                <p>{{ __('Al registrarte o utilizar edenti aceptas respetar los derechos de autor de los creadores, mantener la seguridad de tu cuenta y utilizar los recursos digitales únicamente dentro del alcance de la licencia adquirida.') }}</p>
            </section>
            <section class="space-y-2">
                <h2 class="text-base font-black text-zinc-950">2. {{ __('Publicación y ventas de creadores') }}</h2>
                <p>{{ __('Los creadores garantizan ser titulares legítimos de todo archivo subido a edenti. La plataforma aplica la comisión vigente configurada por administración sobre cada venta completada, acreditando el saldo neto automáticamente en las ganancias del creador.') }}</p>
            </section>
            <section class="space-y-2">
                <h2 class="text-base font-black text-zinc-950">3. {{ __('Créditos, compras y retiros') }}</h2>
                <p>{{ __('Los créditos recargados mediante PayPal se acreditan tras la verificación oficial del pago. Las solicitudes de retiro de ganancias están sujetas al monto mínimo vigente y a validación administrativa.') }}</p>
            </section>
        @elseif($pageKey === 'privacy')
            <section class="space-y-2">
                <h2 class="text-base font-black text-zinc-950">1. {{ __('Datos que recopilamos') }}</h2>
                <p>{{ __('Recopilamos únicamente los datos necesarios para operar tu cuenta, procesar pagos y retiros, entregar descargas protegidas y enviarte notificaciones transaccionales o push si las activas.') }}</p>
            </section>
            <section class="space-y-2">
                <h2 class="text-base font-black text-zinc-950">2. {{ __('Almacenamiento y seguridad') }}</h2>
                <p>{{ __('Los archivos descargables privados y documentos de verificación se almacenan de forma protegida mediante enlaces firmados temporales. Nunca compartimos tus credenciales ni datos bancarios con terceros.') }}</p>
            </section>
        @elseif($pageKey === 'license')
            <section class="space-y-2">
                <h2 class="text-base font-black text-zinc-950">{{ __('Licencia Comercial Estándar (Royalty-Free)') }}</h2>
                <p>{{ __('Cada compra realizada en edenti incluye un certificado de licencia descargable desde Mi Librería. Puedes utilizar los sonidos, imágenes, videos y plantillas en proyectos personales y comerciales ilimitados sin regalías recurrentes.') }}</p>
                <p>{{ __('Queda prohibido revender, sublicenciar o redistribuir los archivos originales como librería o recurso aislado en otras plataformas.') }}</p>
            </section>
        @else
            <section class="space-y-4">
                <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200/70">
                    <h3 class="font-black text-zinc-950 text-sm">{{ __('¿Cómo compro librerías o ítems individuales?') }}</h3>
                    <p class="text-xs text-zinc-600 mt-1">{{ __('Recarga créditos en tu Billetera con PayPal y adquiere packs completos o ítems individuales en un clic. Quedarán disponibles para siempre en Mi Librería.') }}</p>
                </div>
                <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200/70">
                    <h3 class="font-black text-zinc-950 text-sm">{{ __('¿Cómo descargo una librería completa?') }}</h3>
                    <p class="text-xs text-zinc-600 mt-1">{{ __('Desde Mi Librería o la página del producto puedes descargar cada ítem individualmente o descargar automáticamente el paquete ZIP con todos los archivos.') }}</p>
                </div>
                <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200/70">
                    <h3 class="font-black text-zinc-950 text-sm">{{ __('¿Cómo retiro mis ganancias como creador?') }}</h3>
                    <p class="text-xs text-zinc-600 mt-1">{{ __('Entra a Estudio de Creador → Retirar Dinero, ingresa tu cuenta de PayPal y el monto que deseas retirar una vez alcances el mínimo configurado.') }}</p>
                </div>
            </section>
        @endif
    </div>
</div>
@endsection
