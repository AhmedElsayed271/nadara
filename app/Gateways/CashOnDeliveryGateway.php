<?php

namespace App\Gateways;

use App\Contracts\Payments\PaymentGatewayInterface;
use App\DTO\Payments\PaymentInitiation;
use App\DTO\Payments\PaymentResult;
use App\DTO\Payments\RefundResult;
use App\DTO\Payments\WebhookResult;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use RuntimeException;

class CashOnDeliveryGateway implements PaymentGatewayInterface
{
    public function name(): string
    {
        return 'cod';
    }

    public function label(): string
    {
        return trans('storefront.payment.gateways.cod');
    }

    public function isAvailable(): bool
    {
        return (bool) config('payments.gateways.cod.enabled', true);
    }

    public function initiate(Order $order, Payment $payment): PaymentInitiation
    {
        return new PaymentInitiation(
            status: Payment::STATUS_PROCESSING,
            redirectUrl: null,
            payload: ['provider' => 'cod', 'note' => 'Cash on delivery order confirmed.'],
        );
    }

    public function verifyWebhook(Request $request): WebhookResult
    {
        throw new RuntimeException('Cash on delivery does not support webhooks.');
    }

    public function fetch(Payment $payment): PaymentResult
    {
        return new PaymentResult(status: $payment->status, payload: ['provider' => 'cod']);
    }

    public function refund(Payment $payment, int $amountCents, ?string $reason = null): RefundResult
    {
        throw new RuntimeException(trans('storefront.payment.refunds_not_supported'));
    }

    public function supportsRefunds(): bool
    {
        return false;
    }
}
