<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductTranslation;
use App\Models\Setting;
use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Single-niche demo catalog: the whole storefront is built around one
 * department — Beauty & Skin Care (جمال وعناية بالبشرة).
 *
 * - Exactly one active category (`skin-care`); every other category is
 *   deactivated so the storefront only sells this department.
 * - All products are skin-care/beauty items priced in EGP, most
 *   expensive item is capped at 4,999 (≤ 5,000 EGP).
 * - Every product gets a real photo (downloaded from Unsplash at seed
 *   time into storage/app/public/products/beauty). When a photo cannot
 *   be downloaded (offline), a themed SVG placeholder is generated
 *   instead so products always have an image.
 */
class StorefrontDemoSeeder extends Seeder
{
    /**
     * Unsplash photo ids per image key (used only when the local file
     * does not exist yet).
     */
    protected array $photoIds = [
        'body-lotion'     => '1620916566398-39f1143ab7be',
        'gel-cleanser'    => '1556228720-195a672e8a03',
        'clay-mask'       => '1570172619644-dfd03ed5d881',
        'body-oil'        => '1526947425960-945c6e72858f',
        'routine-set'     => '1571781926291-c477ebfd024b',
        'hydrating-mask'  => '1616394584738-fc6e612e71b9',
        'brush-set'       => '1596462502278-27bfdc403348',
        'body-butter'     => '1625772452859-1c03d5bf1137',
        'white-serum'     => '1556228578-8c89e6adf883',
        'spa-pump'        => '1544161515-4ab6ce6db874',
        'jade-roller-set' => '1598440947619-2c35fc9aa908',
        'vitamin-serum'   => '1585652757141-8837d676fac8',
        'face-oil'        => '1617897903246-719242758050',
        'luxury-serum'    => '1631730359585-38a4935cbec4',
        'massage-oil'     => '1596704017254-9b121068fb31',
        'glow-cream'      => '1615397349754-cfa2066a298e',
        'skincare-trio'   => '1601049676869-702ea24cfd58',
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $this->seedSettings();
            $this->seedVendors();
            $category = $this->seedCategory();
            $this->seedProducts($category);
        });
    }

    protected function seedSettings(): void
    {
        $setting = Setting::query()->first();

        if (!$setting) {
            return;
        }

        $setting->update([
            'site_name' => 'Nadara',
            'currency' => 'EGP',
            'currency_symbol' => 'ج.م',
            'flat_shipping_fee' => 50,
            'free_shipping_threshold' => 500,
            'vat_rate' => 0,
            'contact_email' => 'support@nadara.test',
            'contact_phone' => '+20 100 000 0000',
            'address' => 'Cairo, Egypt',
        ]);
    }

    protected function seedVendors(): void
    {
        // Rename the demo vendors into beauty/skincare sellers so the
        // whole storefront feels like a single beauty store.
        $beautyVendors = [
            1 => ['name' => 'Glow Beauty Store', 'description' => 'Premium skincare, serums and beauty essentials loved across Egypt.'],
            2 => ['name' => 'Pure Skin Co.', 'description' => 'Gentle, dermatologist-inspired care for every skin type.'],
            3 => ['name' => 'Botanica Beauty', 'description' => 'Natural oils, botanical creams and clean beauty rituals.'],
            4 => ['name' => 'Nile Glow', 'description' => 'Local beauty brands and everyday skin-care must-haves.'],
            6 => ['name' => 'LumiSkin', 'description' => 'Brightening treatments and advanced anti-aging care.'],
            7 => ['name' => 'Herbal Glow', 'description' => 'Herbal and natural skin-care goodness in every jar.'],
            8 => ['name' => 'Derma House', 'description' => 'Pharmacy-grade skin care trusted by sensitive skin.'],
        ];

        foreach (Vendor::query()->get() as $vendor) {
            $update = [
                'slug' => Str::slug($vendor->name) . '-' . $vendor->id,
                'is_featured' => in_array($vendor->id, [1, 2, 3, 4], true),
            ];

            if (isset($beautyVendors[$vendor->id])) {
                $update['name'] = $beautyVendors[$vendor->id]['name'];
                $update['description'] = $beautyVendors[$vendor->id]['description'];
                $update['slug'] = Str::slug($update['name']) . '-' . $vendor->id;
            }

            $vendor->update($update);
        }
    }

    protected function seedCategory(): Category
    {
        // The one and only department this store sells.
        $category = Category::query()->where('slug', 'skin-care')->first()
            ?? Category::query()->where('slug', 'beauty')->first()
            ?? Category::query()->create([
                'status' => 1,
                'sort_order' => 1,
                'is_featured' => true,
                'slug' => 'skin-care',
            ]);

        $category->update([
            'slug' => 'skin-care',
            'status' => 1,
            'sort_order' => 1,
            'is_featured' => true,
            'parent_id' => null,
        ]);

        CategoryTranslation::query()->updateOrCreate(
            ['category_id' => $category->id, 'locale' => 'en'],
            ['name' => 'Beauty & Skin Care']
        );

        CategoryTranslation::query()->updateOrCreate(
            ['category_id' => $category->id, 'locale' => 'ar'],
            ['name' => 'جمال وعناية بالبشرة']
        );

        // Every other department is hidden: the site sells skin care only.
        Category::query()
            ->where('id', '!=', $category->id)
            ->update(['status' => 0, 'is_featured' => false]);

        return $category;
    }

    /**
     * @return array<int, array{en:string, ar:string, price:float, photo:string, from:string, to:string, letter:string}>
     */
    protected function catalog(): array
    {
        return [
            ['en' => 'LED Light Therapy Mask Device', 'ar' => 'جهاز قناع العلاج بالضوء LED', 'price' => 4999, 'photo' => 'luxury-serum', 'from' => '#312E81', 'to' => '#6366F1', 'letter' => 'L'],
            ['en' => 'Vitamin C Brightening Serum', 'ar' => 'سيروم فيتامين سي المضيء', 'price' => 850, 'photo' => 'vitamin-serum', 'from' => '#9D174D', 'to' => '#F472B6', 'letter' => 'C'],
            ['en' => 'Hyaluronic Acid Hydrating Serum', 'ar' => 'سيروم حمض الهيالورونيك المرطب', 'price' => 720, 'photo' => 'vitamin-serum', 'from' => '#0369A1', 'to' => '#38BDF8', 'letter' => 'H'],
            ['en' => 'Retinol Anti-Aging Night Serum', 'ar' => 'سيروم الريتينول الليلي المضاد للتجاعيد', 'price' => 1150, 'photo' => 'luxury-serum', 'from' => '#312E81', 'to' => '#92400E', 'letter' => 'R'],
            ['en' => 'Niacinamide 10% Pore Serum', 'ar' => 'سيروم النياسيناميد 10% للمسام', 'price' => 640, 'photo' => 'white-serum', 'from' => '#065F46', 'to' => '#34D399', 'letter' => 'N'],
            ['en' => 'Gentle Gel Cleanser for Sensitive Skin', 'ar' => 'غسول جل لطيف للبشرة الحساسة', 'price' => 420, 'photo' => 'gel-cleanser', 'from' => '#1E3A8A', 'to' => '#6366F1', 'letter' => 'G'],
            ['en' => 'Micellar Cleansing Water 400ml', 'ar' => 'ماء ميسيلار منظف 400 مل', 'price' => 330, 'photo' => 'spa-pump', 'from' => '#0369A1', 'to' => '#38BDF8', 'letter' => 'M'],
            ['en' => 'Cleansing Balm Makeup Remover', 'ar' => 'بلسم منظف لإزالة المكياج', 'price' => 580, 'photo' => 'body-butter', 'from' => '#92400E', 'to' => '#F59E0B', 'letter' => 'B'],
            ['en' => 'Ceramide Moisturizing Cream', 'ar' => 'كريم مرطب بالسيراميد', 'price' => 890, 'photo' => 'skincare-trio', 'from' => '#9D174D', 'to' => '#FB7185', 'letter' => 'C'],
            ['en' => 'Night Repair Cream with Peptides', 'ar' => 'كريم الإصلاح الليلي بالببتيدات', 'price' => 1450, 'photo' => 'luxury-serum', 'from' => '#312E81', 'to' => '#7C3AED', 'letter' => 'N'],
            ['en' => 'Oil-Free Gel Moisturizer', 'ar' => 'مرطب جل خالٍ من الزيوت', 'price' => 690, 'photo' => 'white-serum', 'from' => '#065F46', 'to' => '#6EE7B7', 'letter' => 'O'],
            ['en' => 'Sunscreen SPF 50 Invisible Fluid', 'ar' => 'واقي شمس SPF 50 سائل غير مرئي', 'price' => 540, 'photo' => 'glow-cream', 'from' => '#B45309', 'to' => '#FBBF24', 'letter' => 'S'],
            ['en' => 'Tinted Sunscreen SPF 50', 'ar' => 'واقي شمس ملون SPF 50', 'price' => 610, 'photo' => 'body-lotion', 'from' => '#92400E', 'to' => '#F59E0B', 'letter' => 'T'],
            ['en' => 'Clay Purifying Mask', 'ar' => 'ماسك الطين المنقي', 'price' => 380, 'photo' => 'clay-mask', 'from' => '#6D28D9', 'to' => '#A78BFA', 'letter' => 'M'],
            ['en' => 'Hydrating Sheet Masks - Pack of 5', 'ar' => 'ماسكات ورقية مرطبة - 5 قطع', 'price' => 450, 'photo' => 'hydrating-mask', 'from' => '#0369A1', 'to' => '#7DD3FC', 'letter' => 'H'],
            ['en' => 'Brightening Peel Mask', 'ar' => 'ماسك التقشير للتفتيح', 'price' => 460, 'photo' => 'hydrating-mask', 'from' => '#9D174D', 'to' => '#F9A8D4', 'letter' => 'B'],
            ['en' => 'Rosehip Face Oil', 'ar' => 'زيت ثمر الورد للوجه', 'price' => 770, 'photo' => 'face-oil', 'from' => '#92400E', 'to' => '#FBBF24', 'letter' => 'R'],
            ['en' => 'Pure Argan Face Oil', 'ar' => 'زيت أرغان نقي للوجه', 'price' => 520, 'photo' => 'face-oil', 'from' => '#B45309', 'to' => '#FCD34D', 'letter' => 'A'],
            ['en' => 'Eye Contour Cream with Caffeine', 'ar' => 'كريم محيط العين بالكافيين', 'price' => 830, 'photo' => 'skincare-trio', 'from' => '#831843', 'to' => '#EC4899', 'letter' => 'E'],
            ['en' => 'Hydrating Rose Toner Mist', 'ar' => 'تونر بخاخ الورد المرطب', 'price' => 390, 'photo' => 'spa-pump', 'from' => '#9D174D', 'to' => '#F9A8D4', 'letter' => 'T'],
            ['en' => 'Gentle Exfoliating Scrub', 'ar' => 'مقشر لطيف للبشرة', 'price' => 440, 'photo' => 'body-butter', 'from' => '#065F46', 'to' => '#34D399', 'letter' => 'E'],
            ['en' => 'Shea Body Butter', 'ar' => 'زبدة الجسم بزبدة الشيا', 'price' => 560, 'photo' => 'body-butter', 'from' => '#92400E', 'to' => '#EAB308', 'letter' => 'S'],
            ['en' => 'Nourishing Body Lotion', 'ar' => 'لوشن جسم مغذٍ', 'price' => 480, 'photo' => 'body-lotion', 'from' => '#075985', 'to' => '#38BDF8', 'letter' => 'L'],
            ['en' => 'Coconut Body Oil', 'ar' => 'زيت جوز الهند للجسم', 'price' => 520, 'photo' => 'body-oil', 'from' => '#065F46', 'to' => '#6EE7B7', 'letter' => 'C'],
            ['en' => 'Aromatherapy Massage Oil', 'ar' => 'زيت مساج عطري', 'price' => 610, 'photo' => 'massage-oil', 'from' => '#92400E', 'to' => '#FB923C', 'letter' => 'M'],
            ['en' => 'Complete Skincare Routine Set', 'ar' => 'طقم روتين العناية الكامل بالبشرة', 'price' => 2850, 'photo' => 'routine-set', 'from' => '#312E81', 'to' => '#6366F1', 'letter' => 'S'],
            ['en' => 'Jade Roller & Gua Sha Set', 'ar' => 'طقم الجاد رولر والغوا شا', 'price' => 340, 'photo' => 'jade-roller-set', 'from' => '#065F46', 'to' => '#34D399', 'letter' => 'J'],
            ['en' => 'Illuminating Glow Cream', 'ar' => 'كريم الإشراقة المضيء', 'price' => 980, 'photo' => 'glow-cream', 'from' => '#C2410C', 'to' => '#FB923C', 'letter' => 'G'],
            ['en' => 'Makeup Brush Set - 12 Pieces', 'ar' => 'طقم فرش مكياج - 12 قطعة', 'price' => 720, 'photo' => 'brush-set', 'from' => '#BE185D', 'to' => '#F9A8D4', 'letter' => 'B'],
            ['en' => 'Hydrating Lip Sleeping Mask', 'ar' => 'ماسك الشفاه الليلي المرطب', 'price' => 350, 'photo' => 'skincare-trio', 'from' => '#9D174D', 'to' => '#FDA4AF', 'letter' => 'L'],
        ];
    }

    protected function seedProducts(Category $category): void
    {
        $catalog = $this->catalog();
        $count = count($catalog);

        $activeVendorIds = Vendor::query()
            ->where('status', Vendor::STATUS_ACTIVE)
            ->orderBy('id')
            ->pluck('id')
            ->all();

        $products = Product::query()->orderBy('id')->get();

        foreach ($products as $index => $product) {
            // Products beyond the catalog length repeat the catalog,
            // skipping the 4,999 flagship so it stays unique.
            $entryIndex = $index < $count ? $index : ($index - $count) + 1;
            $cycle = $index < $count ? 0 : 1;
            $entry = $catalog[$entryIndex % $count];

            $vendorId = $activeVendorIds[$index % count($activeVendorIds)];
            $vendor = Vendor::query()->find($vendorId);

            $titleEn = $entry['en'] . ($cycle ? ' #2' : '');
            $titleAr = $entry['ar'] . ($cycle ? ' ٢' : '');

            $price = $cycle ? min(4999, (int) round($entry['price'] * 1.1)) : $entry['price'];

            $compareAt = null;

            if ($product->id % 3 !== 0) {
                $candidate = (int) round($price * 1.3);
                $compareAt = $candidate > $price && $candidate <= 5000 ? $candidate : null;
            }

            $rating = min(5, round(3.8 + (($product->id * 7) % 13) / 10, 1));
            $reviews = 5 + (($product->id * 13) % 320);

            $imagePath = $this->ensureImage($entry);

            $product->update([
                'vendor_id' => $vendorId,
                'title' => $titleEn,
                'slug' => Str::slug($entry['en']) . ($cycle ? '-2' : '') . '-' . $product->id,
                'description' => $titleEn . ' — a skin-care essential from ' . ($vendor?->name ?? 'Nadara') . ', carefully selected for your daily beauty routine.',
                'status' => Product::STATUS_PUBLISHED,
                'published_at' => now()->subDays(($product->id * 3) % 45),
                'price' => $price,
                'compare_at_price' => $compareAt,
                'quantity' => $product->quantity > 0 ? $product->quantity : 12,
                'is_featured' => false,
                'low_stock_threshold' => 5,
                'rating' => $rating,
                'reviews_count' => $reviews,
                'image' => $imagePath,
            ]);

            ProductTranslation::query()->updateOrCreate(
                ['product_id' => $product->id, 'locale' => 'ar'],
                [
                    'title' => $titleAr,
                    'description' => $titleAr . ' — أساسي للعناية بالبشرة من ' . ($vendor?->name ?? 'نضارة') . '، تم اختياره بعناية لروتين جمالك اليومي.',
                ]
            );

            $product->categories()->sync([$category->id]);

            $product->images()->delete();
            $product->images()->create([
                'path' => $imagePath,
                'original_name' => basename($imagePath),
                'mime_type' => Str::endsWith($imagePath, '.svg') ? 'image/svg+xml' : 'image/jpeg',
                'size' => Storage::disk('public')->exists($imagePath)
                    ? Storage::disk('public')->size($imagePath)
                    : 0,
                'is_primary' => true,
                'sort_order' => 0,
            ]);
        }

        Product::query()->whereIn('id', $this->featuredIds())->update(['is_featured' => true]);
    }

    protected function featuredIds(): array
    {
        return Product::query()
            ->whereHas('vendor', fn ($vendor) => $vendor->where('status', Vendor::STATUS_ACTIVE))
            ->orderByDesc('rating')
            ->orderByDesc('reviews_count')
            ->take(8)
            ->pluck('id')
            ->all();
    }

    /**
     * Return the local photo path for a catalog entry, downloading it
     * from Unsplash when missing. Falls back to a generated SVG image
     * so every product always has an image (even offline).
     */
    protected function ensureImage(array $entry): string
    {
        $key = $entry['photo'];
        $jpgPath = 'products/beauty/' . $key . '.jpg';

        if (Storage::disk('public')->exists($jpgPath)) {
            return $jpgPath;
        }

        $url = 'https://images.unsplash.com/photo-' . ($this->photoIds[$key] ?? '')
            . '?auto=format&fit=crop&w=900&h=900&q=80';

        $context = stream_context_create([
            'http' => ['timeout' => 15, 'header' => "User-Agent: NadaraSeeder/1.0\r\n"],
        ]);

        $contents = @file_get_contents($url, false, $context);

        if ($contents !== false && strlen($contents) > 1000) {
            Storage::disk('public')->put($jpgPath, $contents);

            return $jpgPath;
        }

        return $this->placeholder($key, $entry);
    }

    protected function placeholder(string $key, array $entry): string
    {
        $path = 'products/beauty/' . $key . '.svg';

        if (Storage::disk('public')->exists($path)) {
            return $path;
        }

        $from = preg_match('/^#[0-9A-Fa-f]{6}$/', $entry['from']) ? $entry['from'] : '#9D174D';
        $to = preg_match('/^#[0-9A-Fa-f]{6}$/', $entry['to']) ? $entry['to'] : '#F472B6';
        $letter = $entry['letter'] ?: 'B';

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="800" height="800" viewBox="0 0 800 800">
  <defs>
    <linearGradient id="g" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="{$from}"/>
      <stop offset="100%" stop-color="{$to}"/>
    </linearGradient>
  </defs>
  <rect width="800" height="800" fill="url(#g)"/>
  <circle cx="120" cy="120" r="200" fill="rgba(255,255,255,.08)"/>
  <circle cx="700" cy="680" r="240" fill="rgba(255,255,255,.06)"/>
  <rect x="330" y="240" width="140" height="320" rx="28" fill="rgba(255,255,255,.16)" stroke="rgba(255,255,255,.35)" stroke-width="2"/>
  <rect x="360" y="190" width="80" height="60" rx="14" fill="rgba(255,255,255,.28)"/>
  <text x="400" y="440" font-family="Inter, Arial, sans-serif" font-size="120" font-weight="800" fill="#ffffff" text-anchor="middle">{$letter}</text>
</svg>
SVG;

        Storage::disk('public')->put($path, $svg);

        return $path;
    }
}
