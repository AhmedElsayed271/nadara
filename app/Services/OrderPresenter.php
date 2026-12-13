<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderAddress;
use App\Models\OrderItem;
use App\Models\Payment;

class OrderPresenter
{
    public function present(Order $order, bool $detailed = false): array
    {
        $order->loadMissing(['items', 'shippingAddress', 'latestPayment', 'statusHistories']);

        $data = [
            'number' => $order->number,
            'status' => $order->status,
            'status_label' => $order->statusLabel(),
            'payment_status' => $order->payment_status,
            'payment_status_label' => $order->paymentStatusLabel(),
            'subtotal' => (float) $order->subtotal,
            'discount_total' => (float) $order->discount_total,
            'shipping_total' => (float) $order->shipping_total,
            'tax_total' => (float) $order->tax_total,
            'grand_total' => (float) $order->grand_total,
            'currency' => $order->currency,
            'placed_at' => optional($order->placed_at ?? $order->created_at)->toIso8601String(),
            'placed_at_label' => optional($order->placed_at ?? $order->created_at)
                ->locale(app()->getLocale())
                ->translatedFormat('d M Y, H:i'),
            'items_count' => (int) $order->items->sum('quantity'),
            'can_cancel' => $order->canBeCancelled(),
            'can_pay' => $order->status === Order::STATUS_PENDING_PAYMENT,
            'payment' => $order->latestPayment ? $this->payment($order->latestPayment) : null,
        ];

        if ($detailed) {
            $data['items'] = $order->items->map(fn (OrderItem $item) => [
                'id' => $item->id,
                'title' => $item->product_title,
                'vendor' => $item->vendor_name,
                'sku' => $item->sku,
                'image' => $item->image_url,
                'unit_price' => (float) $item->unit_price,
                'quantity' => $item->quantity,
                'line_total' => (float) $item->line_total,
                'product_slug' => $item->product?->slug,
            ])->values();
            $data['shipping_address'] = $order->shippingAddress ? $this->address($order->shippingAddress) : null;
            $data['billing_address'] = $order->billingAddress ? $this->address($order->billingAddress) : null;
            $data['histories'] = $order->statusHistories->map(fn ($history) => [
                'status' => $history->status,
                'label' => trans('storefront.order_statuses.' . $history->status),
                'note' => $history->note,
                'at' => $history->created_at?->toIso8601String(),
                'at_label' => $history->created_at?->locale(app()->getLocale())->translatedFormat('d M Y, H:i'),
            ])->values();
        }

        return $data;
    }

    public function payment(Payment $payment): array
    {
        return [
            'reference' => $payment->reference,
            'provider' => $payment->provider,
            'provider_label' => trans('storefront.payment.gateways.' . $payment->provider),
            'status' => $payment->status,
            'status_label' => $payment->statusLabel(),
            'amount' => (float) $payment->amount,
            'currency' => $payment->currency,
            'paid_at' => optional($payment->paid_at)->toIso8601String(),
        ];
    }

    public function address(OrderAddress $address): array
    {
        return [
            'first_name' => $address->first_name,
            'last_name' => $address->last_name,
            'full_name' => $address->full_name,
            'phone' => $address->phone,
            'email' => $address->email,
            'country' => $address->country,
            'city' => $address->city,
            'area' => $address->area,
            'street' => $address->street,
            'building' => $address->building,
            'apartment' => $address->apartment,
            'postal_code' => $address->postal_code,
            'line' => $address->line,
            'notes' => $address->notes,
        ];
    }
}
