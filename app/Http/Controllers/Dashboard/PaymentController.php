<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Payments\PaymentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class PaymentController extends Controller
{
    public function __construct(protected PaymentService $payments)
    {
        $this->middleware('permissionMiddleware:read-payments')->only(['index', 'show', 'sync']);
        $this->middleware('permissionMiddleware:create-refunds')->only(['refund']);
    }

    public function index(Request $request)
    {
        $query = Payment::query()->with(['order.user']);

        $this->scopeToVendor($query);

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->provider) {
            $query->where('provider', $request->provider);
        }

        if ($request->q) {
            $search = '%' . $request->q . '%';
            $query->where(function (Builder $builder) use ($search) {
                $builder->where('reference', 'like', $search)
                    ->orWhereHas('order', fn (Builder $order) => $order->where('number', 'like', $search));
            });
        }

        $payments = $query->latest()->paginate(15)->withQueryString();

        return view('Dashboard.payments.index', compact('payments'));
    }

    public function show($id)
    {
        $query = Payment::query()->with(['order.user', 'order.shippingAddress', 'transactions', 'refunds.requester']);
        $this->scopeToVendor($query);
        $payment = $query->findOrFail($id);

        return view('Dashboard.payments.show', compact('payment'));
    }

    public function refund(Request $request, $id)
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $query = Payment::query();
        $this->scopeToVendor($query);
        $payment = $query->findOrFail($id);

        try {
            $this->payments->refund(
                $payment,
                (float) $validated['amount'],
                $validated['reason'] ?? null,
                auth('user')->user()
            );
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('dashboard.payments.show', $payment->id)
            ->with('success', trans('admin.Refund created successfully'));
    }

    public function sync($id)
    {
        $query = Payment::query();
        $this->scopeToVendor($query);
        $payment = $query->findOrFail($id);

        try {
            $this->payments->sync($payment);

            return back()->with('success', trans('admin.Payment synced successfully'));
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', $exception->getMessage());
        }
    }

    protected function scopeToVendor(Builder $query): void
    {
        $user = auth('user')->user();

        if ($user && $user->isVendor()) {
            $query->whereHas('order.items', fn (Builder $items) => $items->where('vendor_id', $user->vendor->id));
        }
    }
}
