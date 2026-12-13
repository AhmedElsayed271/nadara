<?php

namespace App\DTO\Payments;

use Carbon\CarbonInterface;

class PaymentResult
{
    public function __construct(
        public string $status,
        public ?string $providerTransactionId = null,
        public ?int $amountCents = null,
        public ?string $currency = null,
        public ?CarbonInterface $paidAt = null,
        public array $payload = [],
    ) {
    }
}
