<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('app_locale', config('app.locale'));

        if (! in_array($locale, ['ru', 'en'], true)) {
            $locale = 'ru';
            $request->session()->put('app_locale', $locale);
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
