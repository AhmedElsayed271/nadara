<?php

namespace App\Gateways\Paymob;

use App\Contracts\Payments\PaymentGatewayInterface;
use App\DTO\Payments\PaymentInitiation;
use App\DTO\Payments\PaymentResult;
use App\DTO\Payments\RefundResult;
use App\DTO\Payments\WebhookResult;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use RuntimeException;

class PaymobGateway implements PaymentGatewayInterface
{
    public function __construct(
        protected PaymobClient $client,
        protected PaymobHmacVerifier $hmac,
        protected array $config = []
    ) {
    }

    public function name(): string
    {
        return 'paymob';
    }

    public function label(): string
    {
        return trans('storefront.payment.gateways.paymob');
    }

    public function isAvailable(): bool
    {
        return (bool) config('payments.gateways.paymob.enabled', false)
            && $this->client->isConfigured()
            && !empty($this->config['hmac_secret']);
    }

    public function initiate(Order $order, Payment $payment): PaymentInitiation
    {
        if (!$this->isAvailable()) {
            throw new RuntimeException(trans('storefront.payment.gateway_unavailable'));
        }

        $providerOrder = $this->client->createOrder($order, $payment);
        $paymentKey = $this->client->requestPaymentKey($order, $payment, (string) $providerOrder['id']);

        return new PaymentInitiation(
            status: Payment::STATUS_REQUIRES_ACTION,
            redirectUrl: $this->client->iframeUrl($paymentKey['token']),
            providerOrderId: (string) $providerOrder['id'],
            providerTransactionId: null,
            payload: [
                'provider' => 'paymob',
                'provider_order' => $providerOrder,
                'payment_key' => [
                    'token' => $paymentKey['token'],
                ],
            ],
        );
    }

    public function verifyWebhook(Request $request): WebhookResult
    {
        if (!$this->hmac->verifyRequest($request)) {
            throw new RuntimeException('Invalid Paymob HMAC signature.');
        }

        $payload = $request->input('obj', $request->all());
        $success = filter_var(data_get($payload, 'success'), FILTER_VALIDATE_BOOLEAN);
        $transactionId = data_get($payload, 'id');

        return new WebhookResult(
            eventKey: 'transaction:' . ($transactionId ?: sha1(json_encode($payload))),
            status: $success ? Payment::STATUS_PAID : Payment::STATUS_FAILED,
            merchantOrderId: data_get($payload, 'order.merchant_order_id'),
            providerOrderId: (string) data_get($payload, 'order.id'),
            providerTransactionId: $transactionId !== null ? (string) $transactionId : null,
            amountCents: data_get($payload, 'amount_cents') !== null ? (int) data_get($payload, 'amount_cents') : null,
            currency: data_get($payload, 'currency'),
            payload: array_merge($payload, ['provider' => 'paymob']),
        );
    }

    public function fetch(Payment $payment): PaymentResult
    {
        if (!$payment->provider_transaction_id) {
            return new PaymentResult(status: $payment->status, payload: ['provider' => 'paymob']);
        }

        $transaction = $this->client->fetchTransaction($payment->provider_transaction_id);
        $success = filter_var(data_get($transaction, 'success'), FILTER_VALIDATE_BOOLEAN);
        $refunded = filter_var(data_get($transaction, 'is_refunded'), FILTER_VALIDATE_BOOLEAN);

        $status = match (true) {
            $refunded => Payment::STATUS_REFUNDED,
            $success => Payment::STATUS_PAID,
            default => Payment::STATUS_FAILED,
        };

        return new PaymentResult(
            status: $status,
            providerTransactionId: (string) (data_get($transaction, 'id') ?: $payment->provider_transaction_id),
            amountCents: data_get($transaction, 'amount_cents') !== null ? (int) data_get($transaction, 'amount_cents') : null,
            currency: data_get($transaction, 'currency'),
            payload: array_merge($transaction, ['provider' => 'paymob']),
        );
    }

    public function refund(Payment $payment, int $amountCents, ?string $reason = null): RefundResult
    {
        if (!$payment->provider_transaction_id) {
            throw new RuntimeException(trans('storefront.payment.missing_transaction'));
        }

        $response = $this->client->refund($payment->provider_transaction_id, $amountCents);
        $success = filter_var(data_get($response, 'success', true), FILTER_VALIDATE_BOOLEAN);

        return new RefundResult(
            success: $success,
            status: $success ? 'processed' : 'failed',
            providerRefundId: data_get($response, 'id') ? (string) data_get($response, 'id') : null,
            payload: $response,
        );
    }

    public function supportsRefunds(): bool
    {
        return (bool) ($this->config['refunds_enabled'] ?? true);
    }
}
