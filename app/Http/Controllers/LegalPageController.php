<?php

namespace App\Http\Controllers;

class LegalPageController extends Controller
{
    public function terms()
    {
        return view('pages.legal', [
            'pageKey' => 'terms',
            'title' => __('Términos de Servicio'),
            'subtitle' => __('Condiciones generales de uso del marketplace digital edenti.'),
        ]);
    }

    public function privacy()
    {
        return view('pages.legal', [
            'pageKey' => 'privacy',
            'title' => __('Política de Privacidad'),
            'subtitle' => __('Cómo protegemos tus datos personales, billetera y actividad en edenti.'),
        ]);
    }

    public function license()
    {
        return view('pages.legal', [
            'pageKey' => 'license',
            'title' => __('Licencia de Uso Comercial'),
            'subtitle' => __('Derechos y alcances de uso para recursos adquiridos en edenti.'),
        ]);
    }

    public function help()
    {
        return view('pages.legal', [
            'pageKey' => 'help',
            'title' => __('Centro de Ayuda y FAQ'),
            'subtitle' => __('Respuestas rápidas sobre compras, descargas, créditos y retiros.'),
        ]);
    }
}
