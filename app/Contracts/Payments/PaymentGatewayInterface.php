<?php

namespace App\Contracts\Payments;

use App\Models\Order;
use App\Models\Payment;
use App\DTO\Payments\PaymentInitiation;
use App\DTO\Payments\PaymentResult;
use App\DTO\Payments\RefundResult;
use App\DTO\Payments\WebhookResult;
use Illuminate\Http\Request;

interface PaymentGatewayInterface
{
    public function name(): string;

    public function label(): string;

    public function isAvailable(): bool;

    public function initiate(Order $order, Payment $payment): PaymentInitiation;

    public function verifyWebhook(Request $request): WebhookResult;

    public function fetch(Payment $payment): PaymentResult;

    public function refund(Payment $payment, int $amountCents, ?string $reason = null): RefundResult;

    public function supportsRefunds(): bool;
}
