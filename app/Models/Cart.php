<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cart extends Model
{
    use HasFactory;

    protected $table = 'carts';

    protected $guarded = [];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(CartItem::class);
    }

    public function activeItems()
    {
        return $this->items()->with(['product.vendor', 'product.translations', 'product.primaryImage']);
    }

    public function getCountAttribute(): int
    {
        return (int) $this->items->sum('quantity');
    }

    public function getSubtotalAttribute(): float
    {
        return round((float) $this->items->sum(function (CartItem $item) {
            return $item->unit_price * $item->quantity;
        }), 2);
    }
}
