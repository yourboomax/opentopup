<?php

namespace App\Payments;

/**
 * A verified webhook, translated to the same shape for every gateway.
 */
final readonly class PaymentNotification
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public string $invoice,
        public PaymentStatus $status,
        public int $amount,
        public ?string $reference = null,
        public array $payload = [],
    ) {}
}
