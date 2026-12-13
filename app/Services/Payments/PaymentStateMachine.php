<?php

namespace App\Services\Payments;

use App\Models\Payment;

class PaymentStateMachine
{
    protected array $transitions = [
        Payment::STATUS_PENDING => [
            Payment::STATUS_PROCESSING,
            Payment::STATUS_REQUIRES_ACTION,
            Payment::STATUS_PAID,
            Payment::STATUS_FAILED,
            Payment::STATUS_CANCELLED,
        ],
        Payment::STATUS_PROCESSING => [
            Payment::STATUS_REQUIRES_ACTION,
            Payment::STATUS_PAID,
            Payment::STATUS_FAILED,
            Payment::STATUS_CANCELLED,
        ],
        Payment::STATUS_REQUIRES_ACTION => [
            Payment::STATUS_PAID,
            Payment::STATUS_FAILED,
            Payment::STATUS_CANCELLED,
        ],
        Payment::STATUS_PAID => [
            Payment::STATUS_PARTIALLY_REFUNDED,
            Payment::STATUS_REFUNDED,
        ],
        Payment::STATUS_PARTIALLY_REFUNDED => [
            Payment::STATUS_REFUNDED,
        ],
    ];

    public function allows(string $from, string $to): bool
    {
        if ($from === $to) {
            return true;
        }

        return in_array($to, $this->transitions[$from] ?? [], true);
    }

    public function apply(Payment $payment, string $status): bool
    {
        if (!$this->allows($payment->status, $status)) {
            return false;
        }

        $payment->status = $status;

        return true;
    }
}
