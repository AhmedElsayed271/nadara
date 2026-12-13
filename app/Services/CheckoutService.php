<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockReservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(
        protected CartService $cartService,
        protected StoreService $store,
        protected OrderService $orderService
    ) {
    }

    public function placeOrder(Cart $cart, array $data, ?User $user = null): Order
    {
        return DB::transaction(function () use ($cart, $data, $user) {
            $cart->load('items.product.vendor');

            if ($cart->items->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => trans('storefront.checkout.empty_cart'),
                ]);
            }

            $productIds = $cart->items->pluck('product_id')->unique()->sort()->values();

            $products = Product::query()
                ->whereIn('id', $productIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $reserved = StockReservation::query()
                ->active()
                ->whereIn('product_id', $productIds)
                ->selectRaw('product_id, SUM(quantity) as reserved')
                ->groupBy('product_id')
                ->pluck('reserved', 'product_id');

            $lineItems = [];
            $subtotal = 0.0;

            foreach ($cart->items as $item) {
                $product = $products->get($item->product_id);

                if (!$product || $product->status !== Product::STATUS_PUBLISHED || !$product->vendor || !$product->vendor->isActive()) {
                    throw ValidationException::withMessages([
                        'cart' => trans('storefront.cart.product_unavailable'),
                    ]);
                }

                $available = (int) $product->quantity - (int) ($reserved[$product->id] ?? 0);

                if ($available < $item->quantity) {
                    throw ValidationException::withMessages([
                        'cart' => trans('storefront.cart.only_left', ['count' => max(0, $available)]),
                    ]);
                }

                $lineTotal = round($product->price * $item->quantity, 2);
                $subtotal += $lineTotal;

                $lineItems[] = [
                    'product' => $product,
                    'quantity' => $item->quantity,
                    'unit_price' => (float) $product->price,
                    'line_total' => $lineTotal,
                ];
            }

            $shippingTotal = $this->store->shippingFor($subtotal);
            $taxTotal = $this->store->taxFor($subtotal);
            $grandTotal = round($subtotal + $shippingTotal + $taxTotal, 2);

            $order = Order::query()->create([
                'number' => $this->generateNumber(),
                'user_id' => $user?->id,
                'status' => Order::STATUS_PENDING_PAYMENT,
                'payment_status' => Order::PAYMENT_PENDING,
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'] ?? null,
                'customer_phone' => $data['customer_phone'],
                'subtotal' => $subtotal,
                'shipping_total' => $shippingTotal,
                'tax_total' => $taxTotal,
                'grand_total' => $grandTotal,
                'currency' => $this->store->currency(),
                'notes' => $data['notes'] ?? null,
                'placed_at' => now(),
            ]);

            foreach ($lineItems as $line) {
                $product = $line['product'];

                $order->items()->create([
                    'product_id' => $product->id,
                    'vendor_id' => $product->vendor_id,
                    'product_title' => $product->localizedTitle(),
                    'sku' => $product->sku,
                    'vendor_name' => $product->vendor?->name,
                    'image_path' => $product->getImageUrl(),
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'line_total' => $line['line_total'],
                ]);

                StockReservation::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $line['quantity'],
                    'expires_at' => now()->addMinutes(15),
                ]);
            }

            $shipping = $data['shipping'];
            $order->addresses()->create([
                'type' => 'shipping',
                'first_name' => $shipping['first_name'],
                'last_name' => $shipping['last_name'] ?? null,
                'phone' => $shipping['phone'],
                'email' => $shipping['email'] ?? $data['customer_email'] ?? null,
                'country' => $shipping['country'] ?? 'Egypt',
                'city' => $shipping['city'],
                'area' => $shipping['area'] ?? null,
                'street' => $shipping['street'],
                'building' => $shipping['building'] ?? null,
                'apartment' => $shipping['apartment'] ?? null,
                'postal_code' => $shipping['postal_code'] ?? null,
                'notes' => $shipping['notes'] ?? null,
            ]);

            $this->orderService->history($order, Order::STATUS_PENDING_PAYMENT, trans('storefront.order_history.placed'));

            $cart->items()->delete();

            return $order->load(['items', 'shippingAddress']);
        });
    }

    public function generateNumber(): string
    {
        do {
            $number = 'ORD-' . now()->format('ymd') . '-' . Str::upper(Str::random(5));
        } while (Order::query()->where('number', $number)->exists());

        return $number;
    }
}
