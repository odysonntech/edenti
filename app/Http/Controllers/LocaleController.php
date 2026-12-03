<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class LocaleController extends Controller
{
    public function switch(Request $request, string $locale): RedirectResponse
    {
        if (! in_array($locale, SetLocale::SUPPORTED_LOCALES, true)) {
            abort(404);
        }

        $request->session()->put('locale', $locale);
        Cookie::queue(SetLocale::COOKIE_NAME, $locale, 60 * 24 * 365);

        $previous = url()->previous();
        if (! $previous || str_contains($previous, '/locale/')) {
            return redirect()->route('home');
        }

        return redirect()->back();
    }
}
