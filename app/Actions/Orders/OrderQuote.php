<?php

namespace App\Actions\Orders;

use App\Models\PromoCode;

/**
 * The money side of an order before it exists.
 */
final readonly class OrderQuote
{
    public function __construct(
        // Item price after any flash sale, before the promo discount.
        public int $price,
        public int $discount,
        public int $fee,
        public ?PromoCode $promo,
        public bool $flashSale,
    ) {}

    /**
     * What the payment method charges on, used for its fee and limits.
     */
    public function subtotal(): int
    {
        return $this->price - $this->discount;
    }

    public function total(): int
    {
        return $this->subtotal() + $this->fee;
    }
}
