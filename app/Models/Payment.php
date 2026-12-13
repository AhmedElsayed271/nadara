<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Payment extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_REQUIRES_ACTION = 'requires_action';
    public const STATUS_PAID = 'paid';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_REFUNDED = 'refunded';
    public const STATUS_PARTIALLY_REFUNDED = 'partially_refunded';

    protected $table = 'payments';

    protected $guarded = [];

    protected $casts = [
        'amount' => 'float',
        'payload' => 'array',
        'paid_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public static function generateReference(): string
    {
        return 'PAY-' . Str::upper(Str::random(6)) . '-' . now()->format('ymdHis');
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function transactions()
    {
        return $this->hasMany(PaymentTransaction::class)->latest();
    }

    public function refunds()
    {
        return $this->hasMany(Refund::class);
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isPending(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_PROCESSING, self::STATUS_REQUIRES_ACTION], true);
    }

    public function statusLabel(): string
    {
        return trans('storefront.payment_statuses.' . $this->status);
    }

    public function refundedTotal(): float
    {
        return round((float) $this->refunds()->where('status', 'processed')->sum('amount'), 2);
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }
}
