<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use HasFactory;

    protected $table = 'products';

    public $guarded = [];

    protected $casts = [
        'price'            => 'float',
        'compare_at_price' => 'float',
        'quantity'         => 'integer',
        'low_stock_threshold' => 'integer',
        'is_featured'      => 'boolean',
        'rating'           => 'float',
        'reviews_count'    => 'integer',
        'published_at'     => 'datetime',
    ];

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_ARCHIVED = 'archived';

    public static function statuses(): array
    {
        return [
            self::STATUS_DRAFT     => 'draft',
            self::STATUS_PUBLISHED => 'published',
            self::STATUS_ARCHIVED  => 'archived',
        ];
    }

    //relations
    public function categories()
    {
        return $this->belongsToMany(Category::class, 'category_product')->withTimestamps();
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function primaryImage()
    {
        return $this->hasOne(ProductImage::class)->where('is_primary', true);
    }

    public function translations()
    {
        return $this->hasMany(ProductTranslation::class);
    }

    //scopes
    public function scopeForVendor($query, $vendorId)
    {
        return $query->where('vendor_id', $vendorId);
    }

    public function scopeAvailable($query)
    {
        return $query->whereHas('vendor', function ($vendor) {
            $vendor->where('status', Vendor::STATUS_ACTIVE);
        });
    }

    public function scopePublished($query)
    {
        return $query->where('status', self::STATUS_PUBLISHED)
            ->where(function ($q) {
                $q->whereNull('published_at')->orWhere('published_at', '<=', now());
            });
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopeInStock($query)
    {
        return $query->where('quantity', '>', 0);
    }

    //helpers
    public function isInStock(): bool
    {
        return $this->quantity > 0;
    }

    public function isLowStock(): bool
    {
        return $this->quantity > 0 && $this->quantity <= max(1, (int) $this->low_stock_threshold);
    }

    public function discountPercent(): int
    {
        if (!$this->compare_at_price || $this->compare_at_price <= $this->price) {
            return 0;
        }

        return (int) round((($this->compare_at_price - $this->price) / $this->compare_at_price) * 100);
    }

    public function vendorName(): ?string
    {
        return $this->vendor?->name;
    }
    public function translationFor($locale)
    {
        if ($this->relationLoaded('translations')) {
            return $this->translations->firstWhere('locale', $locale);
        }

        return $this->translations()->where('locale', $locale)->first();
    }

    /**
     * Title in the requested locale, falling back to the primary title.
     */
    public function localizedTitle($locale = null)
    {
        $locale = $locale ?: app()->getLocale();

        if ($locale === config('app.fallback_locale', 'en')) {
            return $this->title;
        }

        $translation = $this->translationFor($locale);

        if ($translation && trim((string) $translation->title) !== '') {
            return $translation->title;
        }

        return $this->title;
    }

    /**
     * Description in the requested locale, falling back to the primary description.
     */
    public function localizedDescription($locale = null)
    {
        $locale = $locale ?: app()->getLocale();

        if ($locale === config('app.fallback_locale', 'en')) {
            return $this->description;
        }

        $translation = $this->translationFor($locale);

        if ($translation && trim((string) $translation->description) !== '') {
            return $translation->description;
        }

        return $this->description;
    }

    public function getImageUrl()
    {
        $path = $this->image;

        if ($path && (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/'))) {
            return $path;
        }

        $disk = Storage::disk('public');

        if (!$path || !$disk->exists($path)) {
            $primary = $this->primaryImage;

            if (!$primary || !$primary->path) {
                $primary = $this->images()->get()->first(function ($image) use ($disk) {
                    return $image->path && (str_starts_with($image->path, 'http') || $disk->exists($image->path));
                });
            } elseif (!str_starts_with($primary->path, 'http') && !$disk->exists($primary->path)) {
                $primary = $this->images()->get()->first(function ($image) use ($disk) {
                    return $image->path && (str_starts_with($image->path, 'http') || $disk->exists($image->path));
                });
            }

            $path = $primary ? $primary->path : null;
        }

        if (!$path) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return asset('storage/' . $path);
    }

    public function quantityBadge()
    {
        if ($this->quantity <= 0) {
            return '<span class="badge badge-danger">' . trans('admin.out of stock') . '</span>';
        }

        if ($this->quantity <= 5) {
            return '<span class="badge badge-warning">' . $this->quantity . ' ' . trans('admin.in stock') . '</span>';
        }

        return '<span class="badge badge-success">' . $this->quantity . ' ' . trans('admin.in stock') . '</span>';
    }
}
