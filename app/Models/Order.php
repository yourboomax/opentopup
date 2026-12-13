<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Observers\OrderObserver;
use App\Support\PhoneNumber;
use Carbon\CarbonInterface;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ObservedBy(OrderObserver::class)]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /*
     * Only Action classes write orders, always with arrays they build
     * themselves. Nothing here is ever filled straight from a request.
     */
    protected $fillable = [
        'customer_id',
        'invoice',
        'product_id',
        'denomination_id',
        'payment_method_id',
        'promo_code_id',
        'product_name',
        'denomination_name',
        'payment_method_name',
        'promo_code',
        'account_data',
        'contact_phone',
        'contact_email',
        'price',
        'discount',
        'flash_sale',
        'fee',
        'unique_code',
        'total',
        'status',
        'gateway',
        'payment_reference',
        'payment_data',
        'provider',
        'provider_reference',
        'serial_number',
        'fulfillment_message',
        'ip_address',
        'expires_at',
        'paid_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'account_data' => 'array',
            'payment_data' => 'array',
            'price' => 'integer',
            'discount' => 'integer',
            'flash_sale' => 'boolean',
            'fee' => 'integer',
            'unique_code' => 'integer',
            'total' => 'integer',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'invoice';
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<Denomination, $this>
     */
    public function denomination(): BelongsTo
    {
        return $this->belongsTo(Denomination::class);
    }

    /**
     * @return BelongsTo<PaymentMethod, $this>
     */
    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<PromoCode, $this>
     */
    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }

    /**
     * @return HasMany<OrderEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class)->latest('id');
    }

    /**
     * @return HasMany<WebhookCall, $this>
     */
    public function webhookCalls(): HasMany
    {
        return $this->hasMany(WebhookCall::class)->latest('id');
    }

    /**
     * The account as one string, the way suppliers expect it.
     */
    public function customerNumber(): string
    {
        $account = $this->account_data ?? [];

        return $this->product?->account_fields?->customerNumber($account) ?? implode('', $account);
    }

    public function isPastDue(): bool
    {
        return $this->status === OrderStatus::Pending
            && $this->expires_at !== null
            && $this->expires_at->isPast();
    }

    /**
     * Append a line to the order timeline.
     */
    public function log(string $message, string $actor = 'system', ?OrderStatus $status = null): OrderEvent
    {
        return $this->events()->create([
            'status' => $status?->value,
            'message' => $message,
            'actor' => $actor,
        ]);
    }

    /**
     * Orders placed with this WhatsApp number in any form checkout accepts.
     */
    #[Scope]
    protected function fromPhone(Builder $query, string $phone): void
    {
        $local = substr(PhoneNumber::normalize($phone), 2);

        $query->whereIn('contact_phone', ['0'.$local, '62'.$local, '+62'.$local]);
    }

    /**
     * Orders of the same buyer: same email, or same WhatsApp number when
     * one was given.
     */
    #[Scope]
    protected function fromBuyer(Builder $query, string $email, ?string $phone = null): void
    {
        $query->where(function (Builder $query) use ($email, $phone) {
            $query->whereRaw('LOWER(contact_email) = ?', [mb_strtolower(trim($email))]);

            if (filled($phone)) {
                $query->orWhere(fn (Builder $query) => $query->fromPhone($phone));
            }
        });
    }

    #[Scope]
    protected function withStatus(Builder $query, ?string $status): void
    {
        if ($status !== null && OrderStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }
    }

    #[Scope]
    protected function paid(Builder $query): void
    {
        $query->whereIn('status', OrderStatus::paidStatuses());
    }

    #[Scope]
    protected function paidBetween(Builder $query, CarbonInterface $from, CarbonInterface $to): void
    {
        $query->whereBetween('paid_at', [$from, $to]);
    }

    #[Scope]
    protected function createdSince(Builder $query, CarbonInterface $from): void
    {
        $query->where('created_at', '>=', $from);
    }

    /**
     * In delivery for over a minute, so the webhook may not come. Orders
     * stuck for days are left to an admin instead of polled forever.
     */
    #[Scope]
    protected function awaitingSupplier(Builder $query): void
    {
        $query->where('status', OrderStatus::Processing)
            ->whereBetween('paid_at', [now()->subDays(2), now()->subMinute()]);
    }

    /**
     * Paid but not delivered yet, or delivery failed. These need an eye.
     */
    #[Scope]
    protected function needsAttention(Builder $query): void
    {
        $query->whereIn('status', [OrderStatus::Paid, OrderStatus::Processing, OrderStatus::Failed]);
    }

    /**
     * DATE() works on MySQL, MariaDB and SQLite alike.
     */
    #[Scope]
    protected function dailyRevenue(Builder $query): void
    {
        $query->selectRaw('DATE(paid_at) as day, SUM(total) as revenue, COUNT(*) as orders')
            ->groupByRaw('DATE(paid_at)');
    }

    #[Scope]
    protected function topProducts(Builder $query, int $limit): void
    {
        $query->selectRaw('product_name, COUNT(*) as orders, SUM(total) as revenue')
            ->groupBy('product_name')
            ->orderByDesc('revenue')
            ->limit($limit);
    }

    #[Scope]
    protected function pastDue(Builder $query): void
    {
        $query->where('status', OrderStatus::Pending)->where('expires_at', '<', now());
    }

    #[Scope]
    protected function search(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        // Bound as a parameter, so a stray % or _ only widens the search.
        $like = '%'.$term.'%';

        $query->where(fn (Builder $inner) => $inner
            ->where('invoice', 'like', $like)
            ->orWhere('contact_phone', 'like', $like)
            ->orWhere('contact_email', 'like', $like)
            ->orWhere('product_name', 'like', $like));
    }
}
