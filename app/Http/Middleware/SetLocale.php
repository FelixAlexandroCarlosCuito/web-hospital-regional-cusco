<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Aplica el idioma persistido en sesión restringido a los locales habilitados por la aplicación.
 */
class SetLocale
{
    private const LOCALES_PERMITIDOS = ['es', 'qu'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale', config('app.locale', 'es'));

        if (!in_array($locale, self::LOCALES_PERMITIDOS, true)) {
            $locale = 'es';
        }

        app()->setLocale($locale);

        return $next($request);
    }
}