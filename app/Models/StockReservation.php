<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockReservation extends Model
{
    use HasFactory;

    protected $table = 'stock_reservations';

    protected $guarded = [];

    protected $casts = [
        'quantity' => 'integer',
        'expires_at' => 'datetime',
        'released_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function isActive(): bool
    {
        return $this->released_at === null && $this->expires_at && $this->expires_at->isFuture();
    }

    public function scopeActive($query)
    {
        return $query->whereNull('released_at')->where('expires_at', '>', now());
    }
}
