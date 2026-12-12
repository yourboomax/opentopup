<?php

namespace App\Fulfillment;

final readonly class FulfillmentResult
{
    public function __construct(
        public FulfillmentStatus $status,
        public ?string $invoice = null,
        public ?string $reference = null,
        public ?string $serialNumber = null,
        public ?string $message = null,
    ) {}

    public static function success(?string $serialNumber = null, ?string $reference = null, ?string $message = null, ?string $invoice = null): self
    {
        return new self(FulfillmentStatus::Success, $invoice, $reference, $serialNumber, $message);
    }

    public static function pending(?string $reference = null, ?string $message = null, ?string $invoice = null): self
    {
        return new self(FulfillmentStatus::Pending, $invoice, $reference, null, $message);
    }

    public static function failed(?string $message = null, ?string $reference = null, ?string $invoice = null): self
    {
        return new self(FulfillmentStatus::Failed, $invoice, $reference, null, $message);
    }
}
