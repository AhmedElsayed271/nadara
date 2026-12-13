<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\StockReservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function markPaid(Order $order, ?Payment $payment = null): void
    {
        DB::transaction(function () use ($order, $payment) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->payment_status === Order::PAYMENT_PAID) {
                return;
            }

            $items = $order->items()->get();
            $products = Product::query()
                ->whereIn('id', $items->pluck('product_id')->filter())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($items as $item) {
                $product = $products->get($item->product_id);

                if ($product) {
                    $product->decrement('quantity', min($product->quantity, $item->quantity));
                }
            }

            StockReservation::query()
                ->where('order_id', $order->id)
                ->whereNull('released_at')
                ->update(['released_at' => now()]);

            $order->update([
                'status' => Order::STATUS_PROCESSING,
                'payment_status' => Order::PAYMENT_PAID,
                'paid_at' => now(),
            ]);

            if ($payment) {
                $payment->update([
                    'status' => Payment::STATUS_PAID,
                    'paid_at' => now(),
                ]);
            }

            $this->history($order, Order::STATUS_PROCESSING, trans('storefront.order_history.paid'));
        });
    }

    public function cancel(Order $order, ?string $reason = null, ?User $user = null): void
    {
        DB::transaction(function () use ($order, $reason, $user) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (in_array($order->status, [Order::STATUS_CANCELLED, Order::STATUS_DELIVERED], true)) {
                return;
            }

            $wasPaid = $order->isPaid();

            StockReservation::query()
                ->where('order_id', $order->id)
                ->whereNull('released_at')
                ->update(['released_at' => now()]);

            if ($wasPaid) {
                $items = $order->items()->get();
                $products = Product::query()
                    ->whereIn('id', $items->pluck('product_id')->filter())
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($items as $item) {
                    if ($product = $products->get($item->product_id)) {
                        $product->increment('quantity', $item->quantity);
                    }
                }
            }

            $order->update([
                'status' => Order::STATUS_CANCELLED,
                'cancelled_at' => now(),
            ]);

            $this->history($order, Order::STATUS_CANCELLED, $reason, $user?->id);
        });
    }

    public function updateStatus(Order $order, string $status, ?string $note = null, ?User $user = null): void
    {
        if (!array_key_exists($status, Order::statuses())) {
            return;
        }

        if ($status === Order::STATUS_CANCELLED) {
            $this->cancel($order, $note, $user);

            return;
        }

        if ($order->status === $status) {
            return;
        }

        $order->update(['status' => $status]);

        if ($status === Order::STATUS_DELIVERED) {
            $order->update(['payment_status' => $order->payment_status]);
        }

        $this->history($order, $status, $note, $user?->id);
    }

    public function releaseExpiredReservations(): int
    {
        $expiredOrderIds = StockReservation::query()
            ->whereNull('released_at')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->pluck('order_id')
            ->unique();

        $count = 0;

        foreach ($expiredOrderIds as $orderId) {
            $order = Order::query()->find($orderId);

            if ($order && $order->status === Order::STATUS_PENDING_PAYMENT) {
                $this->cancel($order, trans('storefront.order_history.expired'));
                $count++;
            }
        }

        return $count;
    }

    public function history(Order $order, string $status, ?string $note = null, ?int $userId = null): void
    {
        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'status' => $status,
            'note' => $note,
            'created_by' => $userId,
        ]);
    }
}
