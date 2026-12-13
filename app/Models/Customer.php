<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

/**
 * A buyer account. Signs in with a code sent by email, see LoginCodes.
 */
class Customer extends Authenticatable
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    protected $fillable = ['email', 'name', 'phone'];

    protected $hidden = ['remember_token'];

    protected function casts(): array
    {
        return [
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Order count, money spent on paid orders and the last order date, for
     * the admin member list.
     */
    #[Scope]
    protected function withOrderStats(Builder $query): void
    {
        $query->withCount('orders')
            ->withSum(['orders as spent' => fn (Builder $orders) => $orders->paid()], 'total')
            ->withMax('orders as last_order_at', 'created_at');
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
            ->where('email', 'like', $like)
            ->orWhere('name', 'like', $like)
            ->orWhere('phone', 'like', $like));
    }

    public function displayName(): string
    {
        return $this->name ?: Str::before($this->email, '@');
    }

    /**
     * Account details used on earlier orders of a product, newest first,
     * limited to the fields the product still asks for.
     *
     * @param  list<string>  $fieldKeys
     * @return list<array<string, string>>
     */
    public function savedAccountsFor(Product $product, array $fieldKeys, int $limit = 5): array
    {
        return $this->orders()
            ->where('product_id', $product->id)
            ->latest('id')
            ->limit(30)
            ->pluck('account_data')
            ->map(fn (?array $account) => array_intersect_key($account ?? [], array_flip($fieldKeys)))
            ->filter(fn (array $account) => count($account) === count($fieldKeys))
            ->unique(fn (array $account) => json_encode($account))
            ->take($limit)
            ->values()
            ->all();
    }
}
