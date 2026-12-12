<?php

namespace App\Models;

use Database\Factories\DenominationFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Denomination extends Model
{
    /** @use HasFactory<DenominationFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'group_name',
        'sku',
        'price',
        'original_price',
        'cost_price',
        'flash_price',
        'flash_starts_at',
        'flash_ends_at',
        'flash_stock',
        'is_active',
        'sort_order',
    ];

    // Cost price is business data, never sent to the storefront.
    protected $hidden = ['cost_price'];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'original_price' => 'integer',
            'cost_price' => 'integer',
            'flash_price' => 'integer',
            'flash_starts_at' => 'datetime',
            'flash_ends_at' => 'datetime',
            'flash_stock' => 'integer',
            'flash_sold' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * A flash sale needs a lower price, a window that is open right now and
     * stock left. Outside of that the normal price applies.
     */
    public function onFlashSale(): bool
    {
        return $this->flash_price !== null
            && $this->flash_price < $this->price
            && $this->flash_starts_at?->isPast() === true
            && $this->flash_ends_at?->isFuture() === true
            && ($this->flash_stock === null || $this->flash_sold < $this->flash_stock);
    }

    public function currentPrice(): int
    {
        return $this->onFlashSale() ? (int) $this->flash_price : $this->price;
    }

    /**
     * What the storefront shows. Stock numbers only appear while the sale
     * runs, cost and sold counts never leave the server.
     *
     * @return array<string, mixed>
     */
    public function forStorefront(): array
    {
        $flash = $this->onFlashSale();

        return [
            ...$this->only(['id', 'name', 'group_name']),
            'price' => $this->currentPrice(),
            // A flash sale shows the normal price struck through.
            'original_price' => $flash ? $this->price : $this->original_price,
            'flash_sale' => $flash ? [
                'ends_at' => $this->flash_ends_at->toIso8601String(),
                'stock_left' => $this->flash_stock !== null ? $this->flash_stock - $this->flash_sold : null,
                'stock' => $this->flash_stock,
            ] : null,
        ];
    }

    /**
     * For the admin form: cost price included, flash sale dates in the
     * store's local time the way datetime-local inputs show and send them.
     *
     * @return array<string, mixed>
     */
    public function forAdmin(): array
    {
        return [
            ...$this->makeVisible('cost_price')->toArray(),
            'flash_starts_at' => $this->flash_starts_at?->format('Y-m-d\TH:i'),
            'flash_ends_at' => $this->flash_ends_at?->format('Y-m-d\TH:i'),
        ];
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Items for the flash sale row on the home page, with their product.
     */
    #[Scope]
    protected function onFlashSaleShelf(Builder $query): void
    {
        $query->active()
            ->flashSaleRunning()
            ->whereHas('product', fn (Builder $product) => $product->where('is_active', true))
            ->with('product:id,name,slug,publisher,image,accent_color')
            ->orderBy('flash_ends_at');
    }

    /**
     * Rough filter for flash sales running now. onFlashSale() still has the
     * final word, it also compares prices.
     */
    #[Scope]
    protected function flashSaleRunning(Builder $query): void
    {
        $query->whereNotNull('flash_price')
            ->where('flash_starts_at', '<=', now())
            ->where('flash_ends_at', '>', now())
            ->where(fn (Builder $query) => $query->whereNull('flash_stock')->orWhereColumn('flash_sold', '<', 'flash_stock'));
    }

    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('price');
    }
}
