<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;
use Staudenmeir\LaravelAdjacencyList\Eloquent\HasRecursiveRelationships;
class Category extends Model implements TranslatableContract
{
    use HasFactory, Translatable, SoftDeletes;
    use HasRecursiveRelationships;
    protected $table = 'categories';
    public $translatedAttributes = ['name'];
    protected $guarded = [];

    protected $casts = [
        'status' => 'integer',
        'sort_order' => 'integer',
        'is_featured' => 'boolean',
    ];

    public function products()
    {
        return $this->belongsToMany(Product::class, 'category_product')->withTimestamps();
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }

    public function localizedName($locale = null): string
    {
        $locale = $locale ?: app()->getLocale();
        $translation = $this->translations->firstWhere('locale', $locale);

        return $translation->name ?? $this->name ?? '';
    }

    public function getParentKeyName()
    {
        return 'parent_id';
    }

    public function getLocalKeyName()
    {
        return 'id';
    }

    public function getPath(){
        $cats = $this->ancestors()->orderBy('depth', 'ASC')->get();
        $path = '';
        foreach($cats as $cat){
            $path .= '/' . $cat->translate(LaravelLocalization::getCurrentLocale())->name;
        }

        return $path;
    }
}
