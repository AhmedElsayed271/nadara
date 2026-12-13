<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function switch(Request $request, string $locale)
    {
        abort_unless(in_array($locale, ['ar', 'en'], true), 404);

        session(['storefront_locale' => $locale]);

        $referer = $request->headers->get('referer');
        $target = $referer ?: url('/' . $locale);

        $parts = parse_url($target);
        $path = $parts['path'] ?? '/';
        $query = $parts['query'] ?? null;

        $segments = array_values(array_filter(explode('/', trim($path, '/')), fn ($segment) => $segment !== ''));

        if (in_array($segments[0] ?? null, ['ar', 'en'], true)) {
            $segments[0] = $locale;
        } else {
            array_unshift($segments, $locale);
        }

        $url = '/' . implode('/', $segments);

        if ($query) {
            $url .= '?' . $query;
        }

        return redirect()->to($url);
    }
}
