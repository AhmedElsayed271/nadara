<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class CatalogService
{
    public function baseProductQuery(): Builder
    {
        return Product::query()
            ->with(['vendor', 'translations', 'images', 'primaryImage', 'categories.translations'])
            ->published()
            ->available();
    }

    public function categories(): Collection
    {
        return Category::query()
            ->active()
            ->with('translations')
            ->withCount(['products' => function ($query) {
                $query->published()->available();
            }])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function featuredCategories(int $limit = 8): Collection
    {
        return $this->categories()
            ->sortByDesc(fn (Category $category) => [$category->is_featured, $category->products_count])
            ->take($limit)
            ->values();
    }

    public function vendors(int $limit = 8): Collection
    {
        return Vendor::query()
            ->active()
            ->withCount(['products' => function ($query) {
                $query->published()->available();
            }])
            ->orderByDesc('is_featured')
            ->orderByDesc('products_count')
            ->take($limit)
            ->get();
    }

    public function homeData(): array
    {
        $featured = $this->baseProductQuery()
            ->where('is_featured', true)
            ->orderByDesc('rating')
            ->latest()
            ->take(8)
            ->get();

        if ($featured->count() < 4) {
            $featured = $this->baseProductQuery()
                ->orderByDesc('rating')
                ->orderByDesc('reviews_count')
                ->take(8)
                ->get();
        }

        $bestSellers = $this->baseProductQuery()
            ->orderByDesc('reviews_count')
            ->orderByDesc('rating')
            ->take(8)
            ->get();

        $newArrivals = $this->baseProductQuery()
            ->latest()
            ->take(8)
            ->get();

        $deals = $this->baseProductQuery()
            ->whereNotNull('compare_at_price')
            ->whereColumn('compare_at_price', '>', 'price')
            ->orderByRaw('((compare_at_price - price) / compare_at_price) DESC')
            ->take(6)
            ->get();

        $categories = $this->featuredCategories(6);
        $vendors = $this->vendors(6);

        $heroPool = $featured->isNotEmpty() ? $featured : $bestSellers;
        $heroPrimary = $heroPool->first(fn (Product $product) => $product->isInStock()) ?? $heroPool->first();
        $heroSecondary = $heroPool
            ->first(fn (Product $product) => $product->isInStock() && $product->id !== $heroPrimary?->id)
            ?? $heroPool->first(fn (Product $product) => $product->id !== $heroPrimary?->id);

        return [
            'hero' => [
                'product' => $this->serializeProduct($heroPrimary),
                'secondary' => $this->serializeProduct($heroSecondary),
            ],
            'featured' => $featured->map(fn (Product $product) => $this->serializeProduct($product))->values(),
            'best_sellers' => $bestSellers->map(fn (Product $product) => $this->serializeProduct($product))->values(),
            'new_arrivals' => $newArrivals->map(fn (Product $product) => $this->serializeProduct($product))->values(),
            'deals' => $deals->map(fn (Product $product) => $this->serializeProduct($product))->values(),
            'categories' => $categories->map(fn (Category $category) => $this->serializeCategory($category))->values(),
            'vendors' => $vendors->map(fn (Vendor $vendor) => $this->serializeVendor($vendor))->values(),
            'stats' => [
                'products' => Product::query()->published()->available()->count(),
                'vendors' => Vendor::query()->active()->count(),
                'categories' => Category::query()->active()->count(),
            ],
        ];
    }

    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $query = $this->baseProductQuery();

        if (!empty($filters['q'])) {
            $term = trim((string) $filters['q']);
            $query->where(function (Builder $builder) use ($term) {
                $builder->where('title', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%")
                    ->orWhereHas('translations', function (Builder $translation) use ($term) {
                        $translation->where('title', 'like', "%{$term}%")
                            ->orWhere('description', 'like', "%{$term}%");
                    })
                    ->orWhereHas('vendor', function (Builder $vendor) use ($term) {
                        $vendor->where('name', 'like', "%{$term}%");
                    });
            });
        }

        if (!empty($filters['category'])) {
            $slug = $filters['category'];
            $query->whereHas('categories', function (Builder $category) use ($slug) {
                $category->where('slug', $slug);
            });
        }

        if (!empty($filters['vendor'])) {
            $slug = $filters['vendor'];
            $query->whereHas('vendor', function (Builder $vendor) use ($slug) {
                $vendor->where('slug', $slug);
            });
        }

        if (!empty($filters['min_price'])) {
            $query->where('price', '>=', (float) $filters['min_price']);
        }

        if (!empty($filters['max_price'])) {
            $query->where('price', '<=', (float) $filters['max_price']);
        }

        if (!empty($filters['in_stock'])) {
            $query->inStock();
        }

        if (!empty($filters['on_sale'])) {
            $query->whereNotNull('compare_at_price')->whereColumn('compare_at_price', '>', 'price');
        }

        $sort = $filters['sort'] ?? 'latest';

        match ($sort) {
            'price_low' => $query->orderBy('price'),
            'price_high' => $query->orderByDesc('price'),
            'rating' => $query->orderByDesc('rating')->orderByDesc('reviews_count'),
            'discount' => $query->orderByRaw('((compare_at_price - price) / NULLIF(compare_at_price, 0)) DESC'),
            default => $query->latest(),
        };

        $perPage = min(48, max(8, (int) ($filters['per_page'] ?? 12)));

        return $query->paginate($perPage)->withQueryString();
    }

    public function findBySlug(string $slug): Product
    {
        return $this->baseProductQuery()->where('slug', $slug)->firstOrFail();
    }

    public function related(Product $product, int $limit = 8): Collection
    {
        $categoryIds = $product->categories->pluck('id');

        return $this->baseProductQuery()
            ->where('products.id', '!=', $product->id)
            ->when($categoryIds->isNotEmpty(), function (Builder $query) use ($categoryIds) {
                $query->whereHas('categories', fn (Builder $category) => $category->whereIn('categories.id', $categoryIds));
            })
            ->orderByDesc('rating')
            ->take($limit)
            ->get();
    }

    public function priceBounds(): array
    {
        $range = $this->baseProductQuery()->selectRaw('MIN(price) as min_price, MAX(price) as max_price')->first();

        return [
            'min' => (int) floor($range->min_price ?? 0),
            'max' => (int) ceil($range->max_price ?? 1000),
        ];
    }

    public function serializeProduct(?Product $product, bool $detailed = false): ?array
    {
        if (!$product) {
            return null;
        }

        $images = $product->relationLoaded('images')
            ? $product->images
            : $product->images()->get();

        $gallery = $images
            ->map(function ($image) {
                $path = $image->path;

                if (!$path) {
                    return null;
                }

                if (str_starts_with($path, 'http') || str_starts_with($path, '/')) {
                    return $path;
                }

                return asset('storage/' . $path);
            })
            ->filter()
            ->values();

        $primaryImage = $product->getImageUrl();

        if ($primaryImage && !$gallery->contains($primaryImage)) {
            $gallery->prepend($primaryImage);
        }

        $data = [
            'id' => $product->id,
            'slug' => $product->slug,
            'title' => $product->localizedTitle(),
            'description' => $product->localizedDescription(),
            'price' => (float) $product->price,
            'compare_at_price' => $product->compare_at_price ? (float) $product->compare_at_price : null,
            'discount_percent' => $product->discountPercent(),
            'image' => $primaryImage,
            'vendor' => $product->vendor ? [
                'id' => $product->vendor->id,
                'name' => $product->vendor->name,
                'slug' => $product->vendor->slug,
            ] : null,
            'categories' => $product->categories->map(fn (Category $category) => [
                'id' => $category->id,
                'name' => $category->localizedName(),
                'slug' => $category->slug,
            ])->values(),
            'rating' => (float) $product->rating,
            'reviews_count' => (int) $product->reviews_count,
            'quantity' => (int) $product->quantity,
            'in_stock' => $product->isInStock(),
            'is_low_stock' => $product->isLowStock(),
            'is_featured' => (bool) $product->is_featured,
            'sku' => $product->sku,
        ];

        if ($detailed) {
            $data['gallery'] = $gallery;
            $data['created_at'] = optional($product->created_at)->toIso8601String();
        }

        return $data;
    }

    public function serializeCategory(Category $category): array
    {
        return [
            'id' => $category->id,
            'slug' => $category->slug,
            'name' => $category->localizedName(),
            'image' => $category->image ? (str_starts_with($category->image, 'http') ? $category->image : asset('uploads/categories/' . $category->image)) : null,
            'products_count' => (int) ($category->products_count ?? 0),
            'is_featured' => (bool) $category->is_featured,
        ];
    }

    public function serializeVendor(Vendor $vendor): array
    {
        return [
            'id' => $vendor->id,
            'slug' => $vendor->slug,
            'name' => $vendor->name,
            'description' => $vendor->description,
            'logo' => $vendor->getLogoUrl(),
            'cover' => $vendor->getCoverUrl(),
            'initials' => $vendor->initials(),
            'products_count' => (int) ($vendor->products_count ?? $vendor->products()->published()->available()->count()),
            'is_featured' => (bool) $vendor->is_featured,
        ];
    }
}
