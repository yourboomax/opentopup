<?php

namespace App\Models;

use App\Enums\PaymentGroup;
use App\Support\PublicImage;
use Database\Factories\PaymentMethodFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentMethod extends Model
{
    /** @use HasFactory<PaymentMethodFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'group',
        'gateway',
        'gateway_code',
        'logo',
        'fee_flat',
        'fee_percent',
        'min_amount',
        'max_amount',
        'account_number',
        'account_name',
        'instructions',
        'unique_code',
        'is_active',
        'sort_order',
    ];

    protected $appends = ['logo_url'];

    protected function casts(): array
    {
        return [
            'group' => PaymentGroup::class,
            'fee_flat' => 'integer',
            'fee_percent' => 'float',
            'min_amount' => 'integer',
            'max_amount' => 'integer',
            'unique_code' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    protected function logoUrl(): Attribute
    {
        return Attribute::get(fn () => PublicImage::url($this->logo));
    }

    /**
     * Fee charged to the buyer for an amount. Rounded up so the store never
     * loses a rupiah to rounding. The storefront mirrors this formula for
     * the preview, but this method is the source of truth.
     */
    public function feeFor(int $amount): int
    {
        // Integer math in basis points, float percentages drift (0.7% of
        // 100000 must be exactly 700, not 701).
        $basisPoints = (int) round($this->fee_percent * 100);

        return $this->fee_flat + intdiv($amount * $basisPoints + 9999, 10000);
    }

    public function accepts(int $amount): bool
    {
        return $amount >= $this->min_amount
            && ($this->max_amount === null || $amount <= $this->max_amount);
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * What the checkout needs to preview fees. Account numbers stay out
     * until an order exists.
     */
    #[Scope]
    protected function forCheckout(Builder $query): void
    {
        $query->select(['id', 'name', 'code', 'group', 'logo', 'fee_flat', 'fee_percent', 'min_amount', 'max_amount', 'unique_code']);
    }

    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }
}
