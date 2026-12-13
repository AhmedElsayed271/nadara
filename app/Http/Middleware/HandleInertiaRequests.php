<?php

namespace App\Http\Middleware;

use App\Services\CartService;
use App\Services\CatalogService;
use App\Services\StoreService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $locale = app()->getLocale();
        $user = Auth::guard('web')->user();

        return array_merge(parent::share($request), [
            'locale' => $locale,
            'direction' => $locale === 'ar' ? 'rtl' : 'ltr',
            'locales' => [
                ['code' => 'ar', 'label' => 'العربية', 'dir' => 'rtl'],
                ['code' => 'en', 'label' => 'English', 'dir' => 'ltr'],
            ],
            'translations' => trans('storefront'),
            'store' => fn () => app(StoreService::class)->settings(),
            'categories' => fn () => app(CatalogService::class)
                ->categories()
                ->map(fn ($category) => [
                    'id' => $category->id,
                    'slug' => $category->slug,
                    'name' => $category->localizedName(),
                    'products_count' => (int) ($category->products_count ?? 0),
                ])
                ->values(),
            'cartSummary' => fn () => app(CartService::class)->summary(),
            'authUser' => $user ? [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
            ] : null,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'status' => fn () => $request->session()->get('status'),
            ],
        ]);
    }
}
