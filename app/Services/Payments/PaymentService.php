<?php

namespace App\Services\Payments;

use App\Contracts\Payments\PaymentGatewayInterface;
use App\DTO\Payments\PaymentInitiation;
use App\DTO\Payments\WebhookResult;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\PaymentWebhookEvent;
use App\Models\Refund;
use App\Models\User;
use App\Services\OrderService;
use App\Services\StoreService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class PaymentService
{
    public function __construct(
        protected PaymentGatewayManager $manager,
        protected PaymentStateMachine $stateMachine,
        protected OrderService $orders,
        protected StoreService $store
    ) {
    }

    public function createPayment(Order $order, string $provider, ?string $method = null): Payment
    {
        $gateway = $this->manager->driver($provider);

        return Payment::query()->create([
            'order_id' => $order->id,
            'provider' => $gateway->name(),
            'reference' => Payment::generateReference(),
            'status' => Payment::STATUS_PENDING,
            'method' => $method,
            'amount' => $order->grand_total,
            'currency' => $order->currency ?: $this->store->currency(),
            'expires_at' => now()->addMinutes(30),
        ]);
    }

    /**
     * @return array{payment: Payment, initiation: PaymentInitiation}
     */
    public function initiate(Order $order, string $provider, ?string $method = null): array
    {
        if (!$this->manager->has($provider)) {
            throw new RuntimeException(trans('storefront.payment.gateway_missing'));
        }

        $gateway = $this->manager->driver($provider);

        if (!$gateway->isAvailable()) {
            throw new RuntimeException(trans('storefront.payment.gateway_unavailable'));
        }

        $payment = $this->createPayment($order, $provider, $method);

        $initiation = $gateway->initiate($order, $payment);

        $payment->update([
            'provider_order_id' => $initiation->providerOrderId,
            'provider_transaction_id' => $initiation->providerTransactionId,
            'status' => $initiation->status,
            'payload' => array_merge($payment->payload ?? [], $initiation->payload),
        ]);

        $this->log($payment, 'initiate', $initiation->status, [
            'provider_order_id' => $initiation->providerOrderId,
            'redirect_url' => $initiation->redirectUrl,
        ], $initiation->payload);

        if ($gateway->name() === 'cod' && $initiation->status === Payment::STATUS_PROCESSING) {
            $order->update(['status' => Order::STATUS_PROCESSING]);
            $this->orders->history($order, Order::STATUS_PROCESSING, trans('storefront.order_history.cod_confirmed'));
        }

        return ['payment' => $payment, 'initiation' => $initiation];
    }

    public function verifyWebhook(string $provider, Request $request): ?PaymentWebhookEvent
    {
        $gateway = $this->manager->driver($provider);
        $result = $gateway->verifyWebhook($request);

        return $this->processWebhookResult($result, $request->all(), $provider);
    }

    public function processWebhookResult(WebhookResult $result, array $rawPayload = [], ?string $provider = null): ?PaymentWebhookEvent
    {
        return DB::transaction(function () use ($result, $rawPayload, $provider) {
            $payment = $this->resolvePayment($result);

            $event = PaymentWebhookEvent::query()->firstOrCreate(
                [
                    'provider' => $provider ?? $result->payload['provider'] ?? 'unknown',
                    'event_key' => $result->eventKey,
                ],
                [
                    'payment_id' => $payment?->id,
                    'payload' => $rawPayload ?: $result->payload,
                ]
            );

            if ($event->processed_at) {
                return $event;
            }

            if (!$payment) {
                $event->update(['processed_at' => now()]);

                return $event;
            }

            if ($result->amountCents !== null && (int) $result->amountCents !== (int) round($payment->amount * 100)) {
                $this->log($payment, 'webhook_rejected', 'amount_mismatch', [
                    'expected' => (int) round($payment->amount * 100),
                    'received' => $result->amountCents,
                ], $result->payload);

                $event->update(['processed_at' => now()]);

                return $event;
            }

            if ($result->currency && strtoupper($result->currency) !== strtoupper($payment->currency)) {
                $this->log($payment, 'webhook_rejected', 'currency_mismatch', [], $result->payload);
                $event->update(['processed_at' => now()]);

                return $event;
            }

            $payment->update([
                'provider_transaction_id' => $result->providerTransactionId ?: $payment->provider_transaction_id,
                'provider_order_id' => $result->providerOrderId ?: $payment->provider_order_id,
            ]);

            $this->applyStatus($payment, $result->status, $result->payload);

            $this->log($payment, 'webhook', $result->status, [
                'event_key' => $result->eventKey,
            ], $result->payload);

            $event->update([
                'payment_id' => $payment->id,
                'processed_at' => now(),
            ]);

            return $event;
        });
    }

    public function applyStatus(Payment $payment, string $status, array $payload = []): void
    {
        $allowed = [
            Payment::STATUS_PENDING,
            Payment::STATUS_PROCESSING,
            Payment::STATUS_REQUIRES_ACTION,
            Payment::STATUS_PAID,
            Payment::STATUS_FAILED,
            Payment::STATUS_CANCELLED,
            Payment::STATUS_REFUNDED,
            Payment::STATUS_PARTIALLY_REFUNDED,
        ];

        if (!in_array($status, $allowed, true)) {
            return;
        }

        if (!$this->stateMachine->allows($payment->status, $status)) {
            return;
        }

        $payment->status = $status;
        $payment->payload = array_merge($payment->payload ?? [], ['last_status_payload' => $payload]);
        $payment->save();

        $order = $payment->order;

        if (!$order) {
            return;
        }

        switch ($status) {
            case Payment::STATUS_PAID:
                $this->orders->markPaid($order, $payment);
                break;
            case Payment::STATUS_FAILED:
                $order->update(['payment_status' => Order::PAYMENT_FAILED]);
                $this->orders->history($order, $order->status, trans('storefront.order_history.payment_failed'));
                break;
            case Payment::STATUS_CANCELLED:
                $this->orders->cancel($order, trans('storefront.order_history.payment_cancelled'));
                break;
            case Payment::STATUS_REFUNDED:
                $order->update(['payment_status' => Order::PAYMENT_REFUNDED]);
                break;
            case Payment::STATUS_PARTIALLY_REFUNDED:
                $order->update(['payment_status' => Order::PAYMENT_PARTIALLY_REFUNDED]);
                break;
        }
    }

    public function sync(Payment $payment): void
    {
        $gateway = $this->manager->driver($payment->provider);

        if (!$gateway->isAvailable()) {
            return;
        }

        $result = $gateway->fetch($payment);

        $payment->update([
            'provider_transaction_id' => $result->providerTransactionId ?: $payment->provider_transaction_id,
        ]);

        if ($result->status && $result->status !== $payment->status) {
            $this->applyStatus($payment, $result->status, $result->payload);
        }

        $this->log($payment, 'sync', $result->status, [], $result->payload);
    }

    public function refund(Payment $payment, float $amount, ?string $reason = null, ?User $user = null): Refund
    {
        $gateway = $this->manager->driver($payment->provider);

        if (!$gateway->supportsRefunds()) {
            throw new RuntimeException(trans('storefront.payment.refunds_not_supported'));
        }

        $alreadyRefunded = $payment->refundedTotal();
        $remaining = round($payment->amount - $alreadyRefunded, 2);

        if ($amount <= 0 || $amount > $remaining) {
            throw new RuntimeException(trans('storefront.payment.invalid_refund_amount'));
        }

        $result = $gateway->refund($payment, (int) round($amount * 100), $reason);

        $refund = Refund::query()->create([
            'payment_id' => $payment->id,
            'order_id' => $payment->order_id,
            'amount' => $amount,
            'currency' => $payment->currency,
            'status' => $result->success ? 'processed' : 'failed',
            'provider_refund_id' => $result->providerRefundId,
            'reason' => $reason,
            'requested_by' => $user?->id,
            'processed_at' => $result->success ? now() : null,
        ]);

        if ($result->success) {
            $newTotal = round($alreadyRefunded + $amount, 2);
            $newStatus = $newTotal >= (float) $payment->amount
                ? Payment::STATUS_REFUNDED
                : Payment::STATUS_PARTIALLY_REFUNDED;

            $payment->status = $newStatus;
            $payment->save();

            $payment->order?->update([
                'payment_status' => $newStatus === Payment::STATUS_REFUNDED
                    ? Order::PAYMENT_REFUNDED
                    : Order::PAYMENT_PARTIALLY_REFUNDED,
            ]);

            $this->orders->history($payment->order, $payment->order->status, trans('storefront.order_history.refunded', ['amount' => $amount]), $user?->id);
        }

        $this->log($payment, 'refund', $result->status, ['amount' => $amount, 'reason' => $reason], $result->payload);

        return $refund;
    }

    public function log(Payment $payment, string $type, ?string $status, array $request = [], array $response = []): PaymentTransaction
    {
        return PaymentTransaction::query()->create([
            'payment_id' => $payment->id,
            'type' => $type,
            'status' => $status,
            'provider_reference' => $payment->provider_transaction_id,
            'request' => $request,
            'response' => $response,
        ]);
    }

    protected function resolvePayment(WebhookResult $result): ?Payment
    {
        if ($result->paymentReference) {
            $payment = Payment::query()->where('reference', $result->paymentReference)->first();

            if ($payment) {
                return $payment;
            }
        }

        if ($result->providerOrderId) {
            $payment = Payment::query()->where('provider_order_id', $result->providerOrderId)->first();

            if ($payment) {
                return $payment;
            }
        }

        if ($result->merchantOrderId) {
            $reference = $this->referenceFromMerchantOrderId($result->merchantOrderId);

            if ($reference) {
                return Payment::query()->where('reference', $reference)->first();
            }
        }

        return null;
    }

    public function referenceFromMerchantOrderId(string $merchantOrderId): ?string
    {
        if (preg_match('/(PAY-[A-Z0-9]+-\d+)$/', $merchantOrderId, $matches)) {
            return $matches[1];
        }

        return null;
    }
}
