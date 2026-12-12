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

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('price');
    }
}
