<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const SUPPORTED_LOCALES = ['es', 'en'];

    public const COOKIE_NAME = 'edenti_locale';

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale')
            ?: $request->cookie(self::COOKIE_NAME)
            ?: config('app.locale', 'es');

        if (! in_array($locale, self::SUPPORTED_LOCALES, true)) {
            $locale = 'es';
        }

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
