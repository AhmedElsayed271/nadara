<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\StockReservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartService
{
    public function __construct(protected CatalogService $catalog, protected StoreService $store)
    {
    }

    public function resolve(bool $create = true): ?Cart
    {
        $userId = auth('web')->id();

        if ($userId) {
            $cart = Cart::query()->where('user_id', $userId)->latest('id')->first();

            if (!$cart && $create) {
                $cart = Cart::query()->create([
                    'user_id' => $userId,
                    'session_id' => session()->getId(),
                    'currency' => $this->store->currency(),
                ]);
            }

            if ($cart) {
                session(['cart_id' => $cart->id]);
            }

            return $cart;
        }

        $cartId = session('cart_id');
        $cart = $cartId ? Cart::query()->whereNull('user_id')->find($cartId) : null;

        if (!$cart && $create) {
            $cart = Cart::query()->create([
                'session_id' => session()->getId(),
                'currency' => $this->store->currency(),
            ]);
            session(['cart_id' => $cart->id]);
        }

        return $cart;
    }

    public function current(bool $create = false): ?Cart
    {
        return $this->resolve($create);
    }

    public function summary(?Cart $cart = null): array
    {
        $cart = $cart ?: $this->current();

        if (!$cart) {
            return [
                'id' => null,
                'items' => [],
                'count' => 0,
                'subtotal' => 0,
                'shipping' => 0,
                'tax' => 0,
                'total' => 0,
                'free_shipping_threshold' => $this->store->settings()['free_shipping_threshold'],
                'remaining_for_free_shipping' => $this->store->settings()['free_shipping_threshold'],
            ];
        }

        $cart->load(['items.product.vendor', 'items.product.translations', 'items.product.images', 'items.product.primaryImage', 'items.product.categories.translations']);

        $items = [];
        $subtotal = 0.0;
        $hasIssues = false;

        foreach ($cart->items as $item) {
            $product = $item->product;

            if (!$product) {
                $item->delete();
                continue;
            }

            $available = $this->availableQuantity($product);
            $issue = null;

            if ($product->status !== Product::STATUS_PUBLISHED || !$product->vendor || !$product->vendor->isActive()) {
                $issue = trans('storefront.cart.unavailable');
                $hasIssues = true;
            } elseif ($item->quantity > $available) {
                $issue = trans('storefront.cart.only_left', ['count' => $available]);
                $hasIssues = true;
            }

            if ((float) $item->unit_price !== (float) $product->price) {
                $item->unit_price = $product->price;
                $item->save();
            }

            $lineTotal = round($item->unit_price * $item->quantity, 2);
            $subtotal += $lineTotal;

            $serialized = $this->catalog->serializeProduct($product);

            $items[] = [
                'id' => $item->id,
                'quantity' => $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'line_total' => $lineTotal,
                'available_quantity' => $available,
                'issue' => $issue,
                'product' => $serialized,
            ];
        }

        $shipping = $this->store->shippingFor($subtotal);
        $tax = $this->store->taxFor($subtotal);

        return [
            'id' => $cart->id,
            'items' => $items,
            'count' => (int) collect($items)->sum('quantity'),
            'subtotal' => round($subtotal, 2),
            'shipping' => $shipping,
            'tax' => $tax,
            'total' => round($subtotal + $shipping + $tax, 2),
            'has_issues' => $hasIssues,
            'free_shipping_threshold' => $this->store->settings()['free_shipping_threshold'],
            'remaining_for_free_shipping' => max(0, round($this->store->settings()['free_shipping_threshold'] - $subtotal, 2)),
        ];
    }

    public function add(Product $product, int $quantity = 1): Cart
    {
        $quantity = max(1, $quantity);
        $cart = $this->resolve();

        $this->assertPurchasable($product, $quantity);

        $item = $cart->items()->where('product_id', $product->id)->first();
        $targetQuantity = ($item?->quantity ?? 0) + $quantity;

        $this->assertPurchasable($product, $targetQuantity);

        if ($item) {
            $item->update([
                'quantity' => $targetQuantity,
                'unit_price' => $product->price,
            ]);
        } else {
            $cart->items()->create([
                'product_id' => $product->id,
                'quantity' => $quantity,
                'unit_price' => $product->price,
            ]);
        }

        return $cart->fresh(['items']);
    }

    public function update(CartItem $item, int $quantity): void
    {
        if ($quantity <= 0) {
            $item->delete();

            return;
        }

        $this->assertPurchasable($item->product, $quantity);

        $item->update([
            'quantity' => $quantity,
            'unit_price' => $item->product->price,
        ]);
    }

    public function remove(CartItem $item): void
    {
        $item->delete();
    }

    public function clear(?Cart $cart = null): void
    {
        $cart = $cart ?: $this->current();

        if ($cart) {
            $cart->items()->delete();
        }
    }

    public function mergeGuestIntoUser(User $user): void
    {
        $guestCartId = session('cart_id');

        if (!$guestCartId) {
            return;
        }

        $guestCart = Cart::query()->whereNull('user_id')->with('items.product')->find($guestCartId);

        if (!$guestCart) {
            return;
        }

        $userCart = Cart::query()->firstOrCreate(
            ['user_id' => $user->id],
            ['session_id' => session()->getId(), 'currency' => $this->store->currency()]
        );

        DB::transaction(function () use ($guestCart, $userCart) {
            foreach ($guestCart->items as $guestItem) {
                $product = $guestItem->product;

                if (!$product) {
                    continue;
                }

                $available = $this->availableQuantity($product);
                $existing = $userCart->items()->where('product_id', $product->id)->first();
                $quantity = min($available, ($existing?->quantity ?? 0) + $guestItem->quantity);

                if ($quantity <= 0) {
                    continue;
                }

                $userCart->items()->updateOrCreate(
                    ['product_id' => $product->id],
                    ['quantity' => $quantity, 'unit_price' => $product->price]
                );
            }

            $guestCart->items()->delete();
            $guestCart->delete();
        });

        session(['cart_id' => $userCart->id]);
    }

    public function availableQuantity(Product $product): int
    {
        $reserved = StockReservation::query()
            ->active()
            ->where('product_id', $product->id)
            ->sum('quantity');

        return max(0, (int) $product->quantity - (int) $reserved);
    }

    public function assertPurchasable(Product $product, int $quantity): void
    {
        if ($product->status !== Product::STATUS_PUBLISHED) {
            throw ValidationException::withMessages([
                'quantity' => trans('storefront.cart.product_unavailable'),
            ]);
        }

        if (!$product->vendor || !$product->vendor->isActive()) {
            throw ValidationException::withMessages([
                'quantity' => trans('storefront.cart.vendor_unavailable'),
            ]);
        }

        $available = $this->availableQuantity($product);

        if ($available < $quantity) {
            throw ValidationException::withMessages([
                'quantity' => trans('storefront.cart.only_left', ['count' => $available]),
            ]);
        }
    }
}
