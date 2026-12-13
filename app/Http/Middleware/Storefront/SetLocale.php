<?php

namespace App\Http\Middleware\Storefront;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SetLocale
{
    public const SUPPORTED = ['ar', 'en'];

    public function handle(Request $request, Closure $next)
    {
        $locale = $request->route('locale');

        if (!in_array($locale, self::SUPPORTED, true)) {
            $locale = config('app.locale', 'ar');
        }

        app()->setLocale($locale);
        Carbon::setLocale($locale);
        session(['storefront_locale' => $locale]);

        return $next($request);
    }
}
