<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Refund;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class RefundController extends Controller
{
    public function __construct()
    {
        $this->middleware('permissionMiddleware:read-refunds')->only(['index']);
    }

    public function index(Request $request)
    {
        $query = Refund::query()->with(['payment', 'order', 'requester']);

        $user = auth('user')->user();

        if ($user && $user->isVendor()) {
            $query->whereHas('order.items', fn (Builder $items) => $items->where('vendor_id', $user->vendor->id));
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->q) {
            $search = '%' . $request->q . '%';
            $query->where(function (Builder $builder) use ($search) {
                $builder->whereHas('payment', fn (Builder $payment) => $payment->where('reference', 'like', $search))
                    ->orWhereHas('order', fn (Builder $order) => $order->where('number', 'like', $search));
            });
        }

        $refunds = $query->latest()->paginate(15)->withQueryString();

        return view('Dashboard.refunds.index', compact('refunds'));
    }
}
