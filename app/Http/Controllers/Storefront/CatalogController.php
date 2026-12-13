<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Vendor;
use App\Services\CatalogService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CatalogController extends Controller
{
    public function __construct(protected CatalogService $catalog)
    {
    }

    public function index(Request $request)
    {
        $filters = $this->filters($request);
        $products = $this->catalog->paginate($filters)->through(
            fn (Product $product) => $this->catalog->serializeProduct($product)
        );

        return Inertia::render('Catalog/Index', [
            'products' => $products,
            'filters' => $filters,
            'priceBounds' => $this->catalog->priceBounds(),
            'categories' => $this->filterCategories(),
            'vendors' => $this->filterVendors(),
            'heading' => $filters['q']
                ? trans('storefront.search.results_for', ['term' => $filters['q']])
                : trans('storefront.catalog.title'),
            'subheading' => null,
            'vendor' => null,
            'category' => null,
            'routeName' => 'storefront.catalog.index',
        ]);
    }

    public function category(string $locale, Request $request, Category $category)
    {
        abort_unless((int) $category->status === 1, 404);

        $filters = $this->filters($request);
        $filters['category'] = $category->slug;

        $products = $this->catalog->paginate($filters)->through(
            fn (Product $product) => $this->catalog->serializeProduct($product)
        );

        return Inertia::render('Catalog/Index', [
            'products' => $products,
            'filters' => $filters,
            'priceBounds' => $this->catalog->priceBounds(),
            'categories' => $this->filterCategories(),
            'vendors' => $this->filterVendors(),
            'heading' => trans('storefront.catalog.category_products', ['name' => $category->localizedName()]),
            'subheading' => null,
            'vendor' => null,
            'category' => [
                'id' => $category->id,
                'slug' => $category->slug,
                'name' => $category->localizedName(),
                'image' => $category->image,
            ],
            'routeName' => 'storefront.catalog.category',
            'routeParams' => ['category' => $category->slug],
        ]);
    }

    public function vendor(string $locale, Request $request, Vendor $vendor)
    {
        abort_unless($vendor->isActive(), 404);

        $filters = $this->filters($request);
        $filters['vendor'] = $vendor->slug;

        $products = $this->catalog->paginate($filters)->through(
            fn (Product $product) => $this->catalog->serializeProduct($product)
        );

        return Inertia::render('Catalog/Index', [
            'products' => $products,
            'filters' => $filters,
            'priceBounds' => $this->catalog->priceBounds(),
            'categories' => $this->filterCategories(),
            'vendors' => $this->filterVendors(),
            'heading' => trans('storefront.catalog.vendor_products', ['name' => $vendor->name]),
            'subheading' => $vendor->description,
            'vendor' => $this->catalog->serializeVendor($vendor),
            'category' => null,
            'routeName' => 'storefront.catalog.vendor',
            'routeParams' => ['vendor' => $vendor->slug],
        ]);
    }

    public function show(string $locale, Product $product)
    {
        abort_unless(
            $product->status === Product::STATUS_PUBLISHED && $product->vendor && $product->vendor->isActive(),
            404
        );

        $product->load(['vendor', 'translations', 'images', 'primaryImage', 'categories.translations']);

        return Inertia::render('Catalog/Show', [
            'product' => $this->catalog->serializeProduct($product, true),
            'related' => $this->catalog->related($product, 8)
                ->map(fn (Product $item) => $this->catalog->serializeProduct($item))
                ->values(),
        ]);
    }

    protected function filters(Request $request): array
    {
        return [
            'q' => trim((string) $request->query('q', '')),
            'category' => (string) $request->query('category', ''),
            'vendor' => (string) $request->query('vendor', ''),
            'min_price' => $request->query('min_price'),
            'max_price' => $request->query('max_price'),
            'in_stock' => (bool) $request->query('in_stock', false),
            'on_sale' => (bool) $request->query('on_sale', false),
            'sort' => (string) $request->query('sort', 'latest'),
            'per_page' => (int) $request->query('per_page', 12),
        ];
    }

    protected function filterCategories()
    {
        return $this->catalog->categories()->map(fn (Category $category) => [
            'id' => $category->id,
            'slug' => $category->slug,
            'name' => $category->localizedName(),
            'products_count' => (int) ($category->products_count ?? 0),
        ])->values();
    }

    protected function filterVendors()
    {
        return $this->catalog->vendors(24)->map(fn (Vendor $vendor) => [
            'id' => $vendor->id,
            'slug' => $vendor->slug,
            'name' => $vendor->name,
        ])->values();
    }
}
