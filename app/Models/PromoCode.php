<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PromoType;
use App\Support\Money;
use Database\Factories\PromoCodeFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PromoCode extends Model
{
    /** @use HasFactory<PromoCodeFactory> */
    use HasFactory;

    /**
     * Gateways refuse zero and tiny amounts, so a promo always leaves at
     * least this much to pay.
     */
    public const MIN_PAYABLE = 1000;

    protected $fillable = [
        'code',
        'description',
        'type',
        'value',
        'max_discount',
        'min_purchase',
        'quota',
        'per_buyer_limit',
        'product_id',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => PromoType::class,
            'value' => 'integer',
            'max_discount' => 'integer',
            'min_purchase' => 'integer',
            'quota' => 'integer',
            'used_count' => 'integer',
            'per_buyer_limit' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Codes are matched case insensitively by always storing them upper case.
     */
    protected function code(): Attribute
    {
        return Attribute::set(fn (string $value) => Str::upper(trim($value)));
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function discountFor(int $price): int
    {
        $discount = match ($this->type) {
            PromoType::Percent => intdiv($price * $this->value, 100),
            PromoType::Fixed => $this->value,
        };

        if ($this->max_discount !== null) {
            $discount = min($discount, $this->max_discount);
        }

        return max(0, min($discount, $price - self::MIN_PAYABLE));
    }

    /**
     * "10% (max Rp 5.000)" or "Rp 5.000".
     */
    public function label(): string
    {
        if ($this->type === PromoType::Fixed) {
            return Money::format($this->value);
        }

        return $this->max_discount !== null
            ? __(':percent% (max :amount)', ['percent' => $this->value, 'amount' => Money::format($this->max_discount)])
            : $this->value.'%';
    }

    /**
     * Orders that still hold this code for the buyer, matched by email or
     * WhatsApp number, so a second address alone does not get around it.
     */
    public function usesBy(string $email, ?string $phone = null): int
    {
        return $this->orders()
            ->fromBuyer($email, $phone)
            ->whereNotIn('status', [OrderStatus::Expired, OrderStatus::Cancelled])
            ->count();
    }

    #[Scope]
    protected function whereCode(Builder $query, string $code): void
    {
        $query->where('code', Str::upper(trim($code)));
    }
}
