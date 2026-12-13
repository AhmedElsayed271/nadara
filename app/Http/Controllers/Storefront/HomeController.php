<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\CatalogService;
use App\Services\OrderPresenter;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Http\Request;
use Inertia\Inertia;

class HomeController extends Controller
{
    public function index(CatalogService $catalog, PaymentGatewayManager $gateways, OrderPresenter $presenter)
    {
        $user = auth('web')->user();

        $recentOrders = $user
            ? Order::query()
                ->where('user_id', $user->id)
                ->latest()
                ->take(2)
                ->get()
                ->map(fn (Order $order) => $presenter->present($order))
                ->values()
            : [];

        return Inertia::render('Home', [
            'data' => $catalog->homeData(),
            'gateways' => $gateways->available(),
            'recentOrders' => $recentOrders,
        ]);
    }

    public function contact()
    {
        return Inertia::render('Contact');
    }
}
