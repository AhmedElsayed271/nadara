<?php

namespace App\DTO\Payments;

class PaymentInitiation
{
    public function __construct(
        public string $status,
        public ?string $redirectUrl = null,
        public ?string $providerOrderId = null,
        public ?string $providerTransactionId = null,
        public array $payload = [],
    ) {
    }
}
