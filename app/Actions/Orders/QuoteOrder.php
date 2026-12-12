<?php

namespace App\Actions\Orders;

use App\Exceptions\PromoCodeException;
use App\Models\Denomination;
use App\Models\PaymentMethod;
use App\Models\PromoCode;

/**
 * The one place that prices an order: flash sale, promo code and fee. The
 * checkout validation, the promo preview and CreateOrder all ask here, so
 * the buyer sees exactly what they pay.
 */
class QuoteOrder
{
    /**
     * @param  bool  $lock  lock the promo row, for use inside the transaction that reserves it
     *
     * @throws PromoCodeException
     */
    public function handle(
        Denomination $denomination,
        PaymentMethod $method,
        ?string $promoCode = null,
        ?string $email = null,
        ?string $phone = null,
        bool $lock = false,
    ): OrderQuote {
        $price = $denomination->currentPrice();
        $promo = filled($promoCode) ? $this->promo((string) $promoCode, $denomination, $email, $phone, $lock) : null;
        $discount = $promo?->discountFor($price) ?? 0;

        return new OrderQuote(
            price: $price,
            discount: $discount,
            fee: $method->feeFor($price - $discount),
            promo: $promo,
            flashSale: $denomination->onFlashSale(),
        );
    }

    /**
     * The per buyer limit needs the buyer's email, the preview before
     * checkout leaves it out and checkout checks it.
     *
     * @throws PromoCodeException
     */
    public function promo(string $code, Denomination $denomination, ?string $email = null, ?string $phone = null, bool $lock = false): PromoCode
    {
        $promo = PromoCode::query()->whereCode($code)->when($lock, fn ($query) => $query->lockForUpdate())->first();

        match (true) {
            $promo === null || ! $promo->is_active => throw PromoCodeException::unknown(),
            $promo->starts_at?->isFuture() === true => throw PromoCodeException::notStarted(),
            $promo->ends_at?->isPast() === true => throw PromoCodeException::ended(),
            $promo->quota !== null && $promo->used_count >= $promo->quota => throw PromoCodeException::usedUp(),
            $promo->product_id !== null && $promo->product_id !== $denomination->product_id => throw PromoCodeException::otherProduct(),
            $denomination->onFlashSale() => throw PromoCodeException::flashSale(),
            $denomination->price < max($promo->min_purchase, PromoCode::MIN_PAYABLE + 1) => throw PromoCodeException::minimum(max($promo->min_purchase, PromoCode::MIN_PAYABLE + 1)),
            $email !== null && $promo->per_buyer_limit !== null && $promo->usesBy($email, $phone) >= $promo->per_buyer_limit => throw PromoCodeException::perBuyer(),
            default => null,
        };

        return $promo;
    }
}
