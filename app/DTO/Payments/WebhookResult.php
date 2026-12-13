<?php

namespace App\DTO\Payments;

class WebhookResult
{
    public function __construct(
        public string $eventKey,
        public string $status,
        public ?string $paymentReference = null,
        public ?string $merchantOrderId = null,
        public ?string $providerOrderId = null,
        public ?string $providerTransactionId = null,
        public ?int $amountCents = null,
        public ?string $currency = null,
        public array $payload = [],
    ) {
    }
}
