<?php

namespace App\Payments;

use Carbon\CarbonInterface;

/**
 * Everything the invoice page needs to tell the buyer how to pay.
 */
final readonly class PaymentInstruction
{
    /**
     * @param  list<string>  $steps
     */
    public function __construct(
        public InstructionType $type,
        public ?string $reference = null,
        public ?string $payCode = null,
        public ?string $accountName = null,
        public ?string $qrString = null,
        public ?string $checkoutUrl = null,
        public ?CarbonInterface $expiresAt = null,
        public array $steps = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type->value,
            'reference' => $this->reference,
            'pay_code' => $this->payCode,
            'account_name' => $this->accountName,
            'qr_string' => $this->qrString,
            'checkout_url' => $this->checkoutUrl,
            'expires_at' => $this->expiresAt?->toIso8601String(),
            'steps' => array_values($this->steps),
        ];
    }
}
