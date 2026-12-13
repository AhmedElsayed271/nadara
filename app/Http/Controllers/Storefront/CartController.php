<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CartController extends Controller
{
    public function __construct(protected CartService $cart)
    {
    }

    public function index()
    {
        return Inertia::render('Cart/Index', [
            'cart' => $this->cart->summary(),
        ]);
    }

    public function store(string $locale, Request $request, Product $product)
    {
        $validated = $request->validate([
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        $this->cart->add($product, (int) ($validated['quantity'] ?? 1));

        if ($request->boolean('buy_now')) {
            return redirect()->route('storefront.checkout.index', ['locale' => app()->getLocale()]);
        }

        return back()->with('success', trans('storefront.cart.added'));
    }

    public function update(string $locale, Request $request, CartItem $item)
    {
        $this->ensureOwnership($item);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
        ]);

        $this->cart->update($item, (int) $validated['quantity']);

        return back()->with('success', trans('storefront.cart.updated'));
    }

    public function destroy(string $locale, CartItem $item)
    {
        $this->ensureOwnership($item);

        $this->cart->remove($item);

        return back()->with('success', trans('storefront.cart.removed'));
    }

    protected function ensureOwnership(CartItem $item): void
    {
        $cart = $this->cart->current(false);

        abort_unless($cart && $item->cart_id === $cart->id, 404);
    }
}
