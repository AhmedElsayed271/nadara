<?php

namespace App\DTO\Payments;

class RefundResult
{
    public function __construct(
        public bool $success,
        public string $status,
        public ?string $providerRefundId = null,
        public array $payload = [],
    ) {
    }
}
