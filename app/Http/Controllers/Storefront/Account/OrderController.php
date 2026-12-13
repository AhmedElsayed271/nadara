<?php

namespace App\Http\Controllers\Storefront\Account;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderPresenter;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class OrderController extends Controller
{
    public function __construct(protected OrderPresenter $presenter, protected OrderService $orders)
    {
    }

    public function index(Request $request)
    {
        $orders = Order::query()
            ->where('user_id', $request->user('web')->id)
            ->latest()
            ->paginate(10)
            ->through(fn (Order $order) => $this->presenter->present($order));

        return Inertia::render('Account/Orders', [
            'orders' => $orders,
        ]);
    }

    public function show(string $locale, Request $request, Order $order)
    {
        $this->ensureOwnership($request, $order);

        return Inertia::render('Account/OrderShow', [
            'order' => $this->presenter->present($order, true),
        ]);
    }

    public function cancel(string $locale, Request $request, Order $order)
    {
        $this->ensureOwnership($request, $order);

        if (!$order->canBeCancelled()) {
            return back()->with('error', trans('storefront.account.cannot_cancel'));
        }

        $this->orders->cancel($order, trans('storefront.account.cancelled'), $request->user('web'));

        return back()->with('success', trans('storefront.account.cancelled'));
    }

    protected function ensureOwnership(Request $request, Order $order): void
    {
        abort_unless((int) $order->user_id === (int) $request->user('web')->id, 404);
    }
}
