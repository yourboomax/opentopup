<?php

namespace App\Models;

use App\Enums\AccountFieldSet;
use App\Support\PublicImage;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'publisher',
        'description',
        'image',
        'accent_color',
        'account_fields',
        'provider',
        'is_popular',
        'is_active',
        'sort_order',
        'source',
        'source_id',
    ];

    protected $appends = ['image_url'];

    protected function casts(): array
    {
        return [
            'account_fields' => AccountFieldSet::class,
            'is_popular' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<Denomination, $this>
     */
    public function denominations(): HasMany
    {
        return $this->hasMany(Denomination::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn () => PublicImage::url($this->image));
    }

    /**
     * The fulfillment driver for this product, falling back to the default.
     */
    public function providerName(): string
    {
        return $this->provider ?: config('fulfillment.default');
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true)
            ->whereHas('category', fn (Builder $category) => $category->where('is_active', true));
    }

    #[Scope]
    protected function popular(Builder $query): void
    {
        $query->where('is_popular', true);
    }

    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Category order first, then product order, so "All" reads like the
     * category tabs.
     */
    #[Scope]
    protected function catalogOrdered(Builder $query): void
    {
        $query->orderBy(
            Category::query()->select('sort_order')->whereColumn('categories.id', 'products.category_id')
        )->orderBy('sort_order')->orderBy('name');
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
            ->where('name', 'like', $like)
            ->orWhere('publisher', 'like', $like));
    }

    /**
     * Everything the product page renders, in two queries.
     */
    #[Scope]
    protected function withStorefrontDetails(Builder $query): void
    {
        $query->with([
            'category:id,name,slug',
            'denominations' => fn ($denominations) => $denominations->active()->ordered(),
        ]);
    }

    #[Scope]
    protected function inCategory(Builder $query, int|string|null $categoryId): void
    {
        if (filled($categoryId)) {
            $query->where('category_id', $categoryId);
        }
    }

    #[Scope]
    protected function relatedTo(Builder $query, Product $product): void
    {
        $query->where('category_id', $product->category_id)->whereKeyNot($product->id);
    }

    /**
     * Columns the storefront needs for product cards. Keeping the list short
     * keeps the home page payload small.
     */
    #[Scope]
    protected function forCards(Builder $query): void
    {
        $query->select(['id', 'category_id', 'name', 'slug', 'publisher', 'image', 'accent_color', 'is_popular']);
    }
}
