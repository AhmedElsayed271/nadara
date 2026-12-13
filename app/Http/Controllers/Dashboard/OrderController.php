<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(protected OrderService $orders)
    {
        $this->middleware('permissionMiddleware:read-orders')->only(['index', 'show']);
        $this->middleware('permissionMiddleware:update-orders')->only(['updateStatus']);
    }

    public function index(Request $request)
    {
        $query = Order::query()
            ->with(['user', 'latestPayment'])
            ->withCount('items');

        $this->scopeToVendor($query);

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->payment_status) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->q) {
            $search = '%' . $request->q . '%';
            $query->where(function (Builder $builder) use ($search) {
                $builder->where('number', 'like', $search)
                    ->orWhere('customer_name', 'like', $search)
                    ->orWhere('customer_phone', 'like', $search)
                    ->orWhere('customer_email', 'like', $search);
            });
        }

        $orders = $query->latest()->paginate(15)->withQueryString();

        return view('Dashboard.orders.index', compact('orders'));
    }

    public function show($id)
    {
        $order = $this->findScoped($id);

        $order->load([
            'user',
            'items.product.vendor',
            'shippingAddress',
            'billingAddress',
            'payments',
            'refunds.requester',
            'statusHistories.creator',
        ]);

        return view('Dashboard.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(Order::statuses()))],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $order = $this->findScoped($id);
        $user = auth('user')->user();

        $payment = $order->latestPayment;

        if ($validated['status'] === Order::STATUS_DELIVERED
            && $payment
            && $payment->provider === 'cod'
            && $order->payment_status !== Order::PAYMENT_PAID) {
            $this->orders->markPaid($order, $payment);
        }

        $this->orders->updateStatus($order, $validated['status'], $validated['note'] ?? null, $user);

        return redirect()
            ->route('dashboard.orders.show', $order->id)
            ->with('success', trans('admin.Order updated successfully'));
    }

    protected function findScoped($id): Order
    {
        $query = Order::query();
        $this->scopeToVendor($query);

        return $query->findOrFail($id);
    }

    protected function scopeToVendor(Builder $query): void
    {
        $user = auth('user')->user();

        if ($user && $user->isVendor()) {
            $query->whereHas('items', fn (Builder $items) => $items->where('vendor_id', $user->vendor->id));
        }
    }
}
