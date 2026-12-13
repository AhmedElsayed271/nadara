<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\Order;
use App\Models\Payment;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\OrderPresenter;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\Payments\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use RuntimeException;
use Throwable;

class CheckoutController extends Controller
{
    public function __construct(
        protected CartService $cart,
        protected CheckoutService $checkout,
        protected PaymentGatewayManager $gateways,
        protected PaymentService $payments,
        protected OrderPresenter $presenter
    ) {
    }

    public function index()
    {
        $summary = $this->cart->summary();

        if (empty($summary['items'])) {
            return redirect()
                ->route('storefront.cart.index', ['locale' => app()->getLocale()])
                ->with('error', trans('storefront.checkout.empty_cart'));
        }

        $user = Auth::guard('web')->user();
        $available = $this->gateways->available();

        return Inertia::render('Checkout/Index', [
            'cart' => $summary,
            'gateways' => $available,
            'defaultGateway' => $this->gateways->default()?->name(),
            'addresses' => $user
                ? $user->addresses()->latest('is_default')->get()->map(fn (Address $address) => [
                    'id' => $address->id,
                    'label' => $address->label,
                    'full_name' => $address->full_name,
                    'first_name' => $address->first_name,
                    'last_name' => $address->last_name,
                    'phone' => $address->phone,
                    'email' => $address->email,
                    'country' => $address->country,
                    'city' => $address->city,
                    'area' => $address->area,
                    'street' => $address->street,
                    'building' => $address->building,
                    'apartment' => $address->apartment,
                    'postal_code' => $address->postal_code,
                    'is_default' => (bool) $address->is_default,
                ])->values()
                : [],
            'customer' => $user ? [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
            ] : null,
        ]);
    }

    public function store(Request $request)
    {
        $available = collect($this->gateways->available())->pluck('name')->all();

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'country' => ['nullable', 'string', 'max:80'],
            'city' => ['required', 'string', 'max:120'],
            'area' => ['nullable', 'string', 'max:120'],
            'street' => ['required', 'string', 'max:255'],
            'building' => ['nullable', 'string', 'max:255'],
            'apartment' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', 'string', Rule::in($available)],
            'save_address' => ['nullable', 'boolean'],
        ]);

        $cart = $this->cart->current(false);

        if (!$cart) {
            return redirect()
                ->route('storefront.cart.index', ['locale' => app()->getLocale()])
                ->with('error', trans('storefront.checkout.empty_cart'));
        }

        $user = Auth::guard('web')->user();

        $order = $this->checkout->placeOrder($cart, [
            'customer_name' => trim($validated['first_name'] . ' ' . ($validated['last_name'] ?? '')),
            'customer_phone' => $validated['phone'],
            'customer_email' => $validated['email'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'shipping' => [
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'] ?? null,
                'phone' => $validated['phone'],
                'email' => $validated['email'] ?? null,
                'country' => $validated['country'] ?? 'Egypt',
                'city' => $validated['city'],
                'area' => $validated['area'] ?? null,
                'street' => $validated['street'],
                'building' => $validated['building'] ?? null,
                'apartment' => $validated['apartment'] ?? null,
                'postal_code' => $validated['postal_code'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ],
        ], $user);

        $this->rememberOrder($order);

        if ($user && $request->boolean('save_address')) {
            $this->saveAddress($user, $validated);
        }

        try {
            $result = $this->payments->initiate($order, $validated['payment_method']);
            $redirectUrl = $result['initiation']->redirectUrl;

            if ($redirectUrl) {
                return Inertia::location($redirectUrl);
            }
        } catch (RuntimeException $exception) {
            report($exception);

            return redirect()
                ->route('storefront.checkout.success', ['locale' => app()->getLocale(), 'order' => $order->number])
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('storefront.checkout.success', ['locale' => app()->getLocale(), 'order' => $order->number])
            ->with('success', trans('storefront.checkout.success_desc', ['number' => $order->number]));
    }

    public function successPage(string $locale, Order $order)
    {
        $this->ensureCanView($order);
        $this->syncPendingPayment($order);

        $order->refresh();

        return Inertia::render('Checkout/Success', [
            'order' => $this->presenter->present($order, true),
        ]);
    }

    public function failedPage(string $locale, Order $order)
    {
        $this->ensureCanView($order);

        return Inertia::render('Checkout/Failed', [
            'order' => $this->presenter->present($order, true),
        ]);
    }

    public function pay(string $locale, Order $order)
    {
        $this->ensureCanView($order);

        if ($order->status !== Order::STATUS_PENDING_PAYMENT) {
            return redirect()
                ->route('storefront.checkout.success', ['locale' => app()->getLocale(), 'order' => $order->number]);
        }

        $gateway = $order->latestPayment?->provider ?: $this->gateways->default()?->name();

        if (!$gateway) {
            return back()->with('error', trans('storefront.payment.gateway_unavailable'));
        }

        try {
            $result = $this->payments->initiate($order, $gateway);

            if ($result['initiation']->redirectUrl) {
                return Inertia::location($result['initiation']->redirectUrl);
            }
        } catch (RuntimeException $exception) {
            report($exception);

            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('storefront.checkout.success', ['locale' => app()->getLocale(), 'order' => $order->number]);
    }

    public function rememberOrder(Order $order): void
    {
        $orders = session()->get('guest_orders', []);

        if (!in_array($order->number, $orders, true)) {
            $orders[] = $order->number;
            session(['guest_orders' => $orders]);
        }
    }

    protected function ensureCanView(Order $order): void
    {
        $userId = Auth::guard('web')->id();

        if ($order->user_id && $userId === $order->user_id) {
            return;
        }

        $guestOrders = session()->get('guest_orders', []);

        abort_unless(in_array($order->number, $guestOrders, true), 403);
    }

    protected function syncPendingPayment(Order $order): void
    {
        $payment = $order->payments()->first();

        if (!$payment || $payment->status === Payment::STATUS_PAID) {
            return;
        }

        try {
            $this->payments->sync($payment);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    protected function saveAddress($user, array $data): void
    {
        $address = $user->addresses()->create([
            'label' => null,
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'] ?? null,
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'country' => $data['country'] ?? 'Egypt',
            'city' => $data['city'],
            'area' => $data['area'] ?? null,
            'street' => $data['street'],
            'building' => $data['building'] ?? null,
            'apartment' => $data['apartment'] ?? null,
            'postal_code' => $data['postal_code'] ?? null,
            'notes' => $data['notes'] ?? null,
            'is_default' => !$user->addresses()->exists(),
        ]);

        if (!$user->default_address_id) {
            $user->update(['default_address_id' => $address->id]);
        }
    }
}
